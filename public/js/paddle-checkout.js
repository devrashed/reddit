(function () {
    'use strict';

    var config = document.getElementById('paddleCheckoutConfig');
    var messageBox = document.querySelector('[data-paddle-checkout-message]');
    var buttons = document.querySelectorAll('[data-paddle-checkout]');

    if (!config || buttons.length === 0) {
        return;
    }

    var environment = config.dataset.environment || 'sandbox';

    if (window.Paddle) {
        if (environment === 'sandbox') {
            window.Paddle.Environment.set('sandbox');
        }

        window.Paddle.Initialize({
            token: config.dataset.clientToken
        });
    }

    function showMessage(message, variant) {
        if (!messageBox) {
            return;
        }

        messageBox.className = 'alert alert-' + (variant || 'danger');
        messageBox.textContent = message;
    }

    function clearMessage() {
        if (!messageBox) {
            return;
        }

        messageBox.className = 'alert alert-danger d-none';
        messageBox.textContent = '';
    }

    function resultUrl(status) {
        var url = new URL(config.dataset.resultUrl, window.location.origin);
        url.searchParams.set('status', status);

        return url.toString();
    }

    function setButtonsDisabled(disabled) {
        buttons.forEach(function (button) {
            button.disabled = disabled;
        });
    }

    buttons.forEach(function (button) {
        function start() {
            var packageId = button.dataset.packageId;

            if (!packageId) {
                return;
            }

            clearMessage();
            setButtonsDisabled(true);

            fetch(config.dataset.storeUrl, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                },
                body: JSON.stringify({ package_id: packageId })
            })
                .then(function (response) {
                    if (response.redirected) {
                        window.location.assign(response.url);

                        return null;
                    }

                    return response.json().then(function (payload) {
                        if (!response.ok) {
                            throw new Error(payload.message || 'We could not start the checkout.');
                        }

                        return payload;
                    });
                })
                .then(function (payload) {
                    if (!payload) {
                        return;
                    }

                    if (!window.Paddle || !payload.transaction_id) {
                        if (payload.checkout_url) {
                            window.location.assign(payload.checkout_url);

                            return;
                        }

                        throw new Error('We could not open the checkout.');
                    }

                    var completed = false;

                    window.Paddle.Checkout.open({
                        transactionId: payload.transaction_id,
                        settings: {
                            displayMode: 'overlay'
                        },
                        eventCallback: function (event) {
                            if (!event || !event.name) {
                                return;
                            }

                            if (event.name === 'checkout.completed') {
                                completed = true;
                                window.location.assign(resultUrl('completed'));

                                return;
                            }

                            if (event.name === 'checkout.closed' && !completed) {
                                setButtonsDisabled(false);
                                showMessage('Checkout closed. No payment was confirmed.', 'warning');

                                return;
                            }

                            if (event.name === 'checkout.error') {
                                setButtonsDisabled(false);
                                showMessage('The checkout could not be completed. Please try again.', 'danger');
                            }
                        }
                    });
                })
                .catch(function (error) {
                    setButtonsDisabled(false);
                    showMessage(error.message || 'We could not start the checkout. Please try again.');
                });
        }

        button.addEventListener('click', start);

        if (button.dataset.autoStart === '1') {
            start();
        }
    });
})();

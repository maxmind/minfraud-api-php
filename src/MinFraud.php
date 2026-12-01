<?php

declare(strict_types=1);

namespace MaxMind;

use MaxMind\Exception\AuthenticationException;
use MaxMind\Exception\HttpException;
use MaxMind\Exception\InsufficientFundsException;
use MaxMind\Exception\InvalidInputException;
use MaxMind\Exception\InvalidRequestException;
use MaxMind\Exception\WebServiceException;
use MaxMind\MinFraud\Model\Factors;
use MaxMind\MinFraud\Model\Insights;
use MaxMind\MinFraud\Model\Score;
use MaxMind\MinFraud\Util;

/**
 * This class provides a client API for accessing MaxMind minFraud Score,
 * Insights and Factors.
 *
 * ## Usage ##
 *
 * The constructor takes your MaxMind account ID and license key. The object
 * returned is immutable. To build up a request, call the `->with*()` methods.
 * Each of these returns a new object (a clone of the original) with the
 * additional data. These can be chained together:
 *
 * ```
 * $client = new MinFraud(6, 'LICENSE_KEY');
 *
 * $score = $client->withDevice(['ip_address'  => '1.1.1.1',
 *                               'session_age' => 3600.5,
 *                               'session_id'  => 'foobar',
 *                               'accept_language' => 'en-US'])
 *                 ->withEmail(['domain' => 'maxmind.com'])
 *                 ->score();
 * ```
 *
 * If the request fails, an exception is thrown.
 *
 * @final
 */
class MinFraud extends MinFraud\ServiceClient implements \JsonSerializable
{
    /**
     * @var array<string, mixed>
     */
    private array $content;

    private bool $hashEmail;

    /**
     * @var array<string>
     */
    private array $locales;

    /**
     * @param int                  $accountId  Your MaxMind account ID
     * @param string               $licenseKey Your MaxMind license key
     * @param array<string, mixed> $options    An array of options. Possible keys:
     *
     *                           - `host` - The host to use when connecting to the web service.
     *                             By default, the client connects to the production host. However,
     *                             during testing and development, you can set this option to
     *                             'sandbox.maxmind.com' to use the Sandbox environment's host. The
     *                             sandbox allows you to experiment with the API without affecting your
     *                             production data.
     *                           - `userAgent` - The prefix for the User-Agent header to use in the
     *                             request.
     *                           - `caBundle` - The bundle of CA root certificates to use in the request.
     *                           - `connectTimeout` - The connect timeout to use for the request.
     *                           - `hashEmail` - By default, the email address is sent in plain text.
     *                             If this is set to `true`, the email address will be normalized and
     *                             converted to an MD5 hash before the request is sent. The email domain
     *                             will continue to be sent in plain text.
     *                           - `timeout` - The timeout to use for the request.
     *                           - `proxy` - The HTTP proxy to use. May include a schema, port,
     *                             username, and password, e.g., `http://username:password@127.0.0.1:10`.
     *                           - `locales` - An array of locale codes to use for the location name
     *                             properties.
     *                           - `validateInput` - Default is `true`. Determines whether values passed
     *                             to the `with*()` methods are validated. A value with the wrong type
     *                             in a `$values` array is always rejected, except in custom inputs.
     *                             It is recommended that you leave validation on while developing and
     *                             only (optionally) disable it before deployment.
     *
     * @throws \RuntimeException   with older web-service-common releases, if HTTP client setup fails
     * @throws WebServiceException if HTTP client setup fails
     */
    public function __construct(
        int $accountId,
        string $licenseKey,
        array $options = []
    ) {
        $this->hashEmail = isset($options['hashEmail']) && $options['hashEmail'];

        if (isset($options['locales'])) {
            $this->locales = $options['locales'];
        } else {
            $this->locales = ['en'];
        }

        parent::__construct($accountId, $licenseKey, $options);
    }

    /**
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        return [
            'content' => $this->content ?? [],
            'hashEmail' => $this->hashEmail,
            'locales' => $this->locales,
        ];
    }

    /**
     * This returns a `MinFraud` object with the array to be sent to the web
     * service set to `$values`. Existing values will be replaced.
     *
     * @link https://dev.maxmind.com/minfraud/api-documentation/?lang=en
     * minFraud API docs
     *
     * @param array<string, mixed> $values The request as a structured array
     *
     * @throws InvalidInputException if a section or shopping cart item is not
     *                               an array, if a value has the wrong type,
     *                               or if validation is enabled and a value is
     *                               invalid or a key is unknown
     *
     * @return MinFraud A new immutable MinFraud object. This object is
     *                  a clone of the original with additional data.
     */
    public function with(array $values): self
    {
        foreach ([
            'account', 'billing', 'credit_card', 'custom_inputs', 'device',
            'email', 'event', 'order', 'payment', 'shipping', 'shopping_cart',
        ] as $section) {
            if (\array_key_exists($section, $values) && !\is_array($values[$section])) {
                throw new InvalidInputException("The $section section must be an array.");
            }
        }
        if (isset($values['shopping_cart'])) {
            foreach ($values['shopping_cart'] as $item) {
                if (!\is_array($item)) {
                    throw new InvalidInputException('Each shopping_cart item must be an array.');
                }
            }
        }

        $new = $this;
        if (\array_key_exists('account', $values)) {
            $new = $new->withAccount($this->remove($values, 'account', ['array']));
        }
        if (\array_key_exists('billing', $values)) {
            $new = $new->withBilling($this->remove($values, 'billing', ['array']));
        }
        if (\array_key_exists('credit_card', $values)) {
            $new = $new->withCreditCard($this->remove($values, 'credit_card', ['array']));
        }
        if (\array_key_exists('custom_inputs', $values)) {
            $new = $new->withCustomInputs($this->remove($values, 'custom_inputs', ['array']));
        }
        if (\array_key_exists('device', $values)) {
            $new = $new->withDevice($this->remove($values, 'device', ['array']));
        }
        if (\array_key_exists('email', $values)) {
            $new = $new->withEmail($this->remove($values, 'email', ['array']));
        }
        if (\array_key_exists('event', $values)) {
            $new = $new->withEvent($this->remove($values, 'event', ['array']));
        }
        if (\array_key_exists('order', $values)) {
            $new = $new->withOrder($this->remove($values, 'order', ['array']));
        }
        if (\array_key_exists('payment', $values)) {
            $new = $new->withPayment($this->remove($values, 'payment', ['array']));
        }
        if (\array_key_exists('shipping', $values)) {
            $new = $new->withShipping($this->remove($values, 'shipping', ['array']));
        }
        if (\array_key_exists('shopping_cart', $values)) {
            foreach ($this->remove($values, 'shopping_cart', ['array']) as $item) {
                $new = $new->withShoppingCartItem($item);
            }
        }

        $this->verifyEmpty($values);

        return $new;
    }

    /**
     * This returns a `MinFraud` object with the `device` array set to
     * the values provided. Existing `device` data will be replaced.
     *
     * @param array<string, mixed> $values         An array of device data. The keys are the same as
     *                                             the JSON keys. You may use either this or the named
     *                                             arguments, but not both.
     * @param string|null          $ipAddress      The IP address associated with the device
     *                                             used by the customer in the transaction.
     *                                             The IP address must be in IPv4 or IPv6
     *                                             presentation format, i.e., dotted-quad
     *                                             notation or the IPv6 hexadecimal-colon
     *                                             notation.
     * @param string|null          $userAgent      The HTTP `User-Agent` header of the browser
     *                                             used in the transaction
     * @param string|null          $acceptLanguage The HTTP `Accept-Language` header of
     *                                             the device used in the transaction
     * @param float|null           $sessionAge     The number of seconds between the creation
     *                                             of the user's session and the time of the
     *                                             transaction. Note that `session_age` is not
     *                                             the duration of the current visit, but the
     *                                             time since the start of the first visit.
     * @param string|null          $sessionId      An ID that uniquely identifies a visitor's
     *                                             session on the site
     * @param string|null          $trackingToken  The tracking token generated by the
     *                                             Device Tracking Add-on for explicit
     *                                             device linking
     *
     * @link https://dev.maxmind.com/minfraud/api-documentation/requests/?lang=en#schema--request--device
     *     minFraud device API docs
     *
     * @throws InvalidInputException if a value has the wrong type, or if
     *                               input validation is enabled and a value is
     *                               invalid or a key is unknown
     *
     * @return MinFraud A new immutable MinFraud object. This object is a clone
     *                  of the original with additional data.
     */
    public function withDevice(
        array $values = [],
        ?string $acceptLanguage = null,
        ?string $ipAddress = null,
        ?float $sessionAge = null,
        ?string $sessionId = null,
        ?string $trackingToken = null,
        ?string $userAgent = null,
    ): self {
        if (\count($values) !== 0) {
            if (\func_num_args() !== 1) {
                throw new \InvalidArgumentException(
                    'You may only provide the $values array or named arguments, not both.',
                );
            }
            $acceptLanguage = $this->removeString($values, 'accept_language');
            $ipAddress = $this->remove($values, 'ip_address');

            $v = $this->remove($values, 'session_age', ['double', 'integer', 'numeric string']);
            if ($v !== null) {
                $sessionAge = (float) $v;
            }


            $sessionId = $this->removeString($values, 'session_id');

            $trackingToken = $this->removeString($values, 'tracking_token');
            $userAgent = $this->removeString($values, 'user_agent');

            $this->verifyEmpty($values);
        }

        if ($acceptLanguage !== null) {
            $values['accept_language'] = $acceptLanguage;
        }

        if ($ipAddress !== null) {
            if (!filter_var($ipAddress, \FILTER_VALIDATE_IP)) {
                $this->maybeThrowInvalidInputException("$ipAddress is an invalid IP address");
            }
            $values['ip_address'] = $ipAddress;
        }

        if ($sessionAge !== null) {
            if ($sessionAge < 0) {
                $this->maybeThrowInvalidInputException("Session age ($sessionAge) must be greater than or equal to 0");
            }
            $values['session_age'] = $sessionAge;
        }

        if ($sessionId !== null) {
            if ($sessionId === ''
                || \strlen($sessionId) > 255) {
                $this->maybeThrowInvalidInputException(
                    "Session ID ($sessionId) must be a string with length between 1 and 255",
                );
            }
            $values['session_id'] = $sessionId;
        }

        if ($trackingToken !== null) {
            $values['tracking_token'] = $trackingToken;
        }

        if ($userAgent !== null) {
            $values['user_agent'] = $userAgent;
        }

        $new = clone $this;
        $new->content['device'] = $values;

        return $new;
    }

    /**
     * This returns a `MinFraud` object with the `event` array set to
     * the values provided. Existing `event` data will be replaced.
     *
     * @param array<string, mixed> $values        An array of event data. The keys are the same as
     *                                            the JSON keys. You may use either this or the named
     *                                            arguments, but not both.
     * @param string|null          $shopId        Your internal ID for the shop, affiliate, or
     *                                            merchant this order is coming from. Required for
     *                                            minFraud users who are resellers, payment
     *                                            providers, gateways and affiliate networks. No
     *                                            specific format is required.
     * @param string|null          $time          The date and time the event occurred. The string
     *                                            must be in the RFC 3339 date-time format. The time
     *                                            must be within the past year. If this field is not
     *                                            in the request, the current time will be used.
     * @param string|null          $transactionId Your internal ID for the transaction. We
     *                                            can use this to locate a specific
     *                                            transaction in our logs, and it will also
     *                                            show up in email alerts and notifications
     *                                            from us to you. No specific format is
     *                                            required.
     * @param string|null          $type          The type of event being scored. The valid types
     *                                            are:
     *                                            - `account_creation`
     *                                            - `account_login`
     *                                            - `credit_application`
     *                                            - `email_change`
     *                                            - `fund_transfer`
     *                                            - `password_reset`
     *                                            - `payout_change`
     *                                            - `purchase`
     *                                            - `recurring_purchase`
     *                                            - `referral`
     *                                            - `sim_swap`
     *                                            - `survey`
     * @param string|null          $party         The party submitting the transaction. The valid values
     *                                            are:
     *                                            - `agent`
     *                                            - `customer`
     *
     * @link https://dev.maxmind.com/minfraud/api-documentation/requests/?lang=en#schema--request--event
     *     minFraud event API docs
     *
     * @throws InvalidInputException if a value has the wrong type, or if
     *                               input validation is enabled and a value is
     *                               invalid or a key is unknown
     *
     * @return MinFraud A new immutable MinFraud object. This object is a clone of
     *                  the original with additional data.
     */
    public function withEvent(
        array $values = [],
        ?string $shopId = null,
        ?string $time = null,
        ?string $transactionId = null,
        ?string $type = null,
        ?string $party = null,
    ): self {
        if (\count($values) !== 0) {
            if (\func_num_args() !== 1) {
                throw new \InvalidArgumentException(
                    'You may only provide the $values array or named arguments, not both.',
                );
            }
            $party = $this->remove($values, 'party');
            $shopId = $this->removeString($values, 'shop_id');
            $time = $this->remove($values, 'time');
            $transactionId = $this->removeString($values, 'transaction_id');
            $type = $this->remove($values, 'type');

            $this->verifyEmpty($values);
        }

        if ($party !== null) {
            if (!\in_array($party, ['agent', 'customer'], true)) {
                $this->maybeThrowInvalidInputException("$party is not a valid party");
            }
            $values['party'] = $party;
        }

        if ($shopId !== null) {
            $values['shop_id'] = $shopId;
        }

        if ($time !== null) {
            $this->verifyRfc3339DateTime($time);
            $values['time'] = $time;
        }

        if ($transactionId !== null) {
            $values['transaction_id'] = $transactionId;
        }

        if ($type !== null) {
            if (!\in_array($type, [
                'account_creation',
                'account_login',
                'credit_application',
                'email_change',
                'fund_transfer',
                'password_reset',
                'payout_change',
                'purchase',
                'recurring_purchase',
                'referral',
                'sim_swap',
                'survey',
            ], true)) {
                $this->maybeThrowInvalidInputException("$type is not a valid event type");
            }
            $values['type'] = $type;
        }

        $new = clone $this;
        $new->content['event'] = $values;

        return $new;
    }

    /**
     * This returns a `MinFraud` object with the `account` array set to
     * the values provided. Existing `account` data will be replaced.
     *
     * @link https://dev.maxmind.com/minfraud/api-documentation/requests/?lang=en#schema--request--account
     *     minFraud account API docs
     *
     * @param array<string, mixed> $values      An array of account data. The keys are the same as
     *                                          the JSON keys. You may use either this or the named
     *                                          arguments, but not both.
     * @param string|null          $userId      a unique user ID associated with the end-user
     *                                          in your system
     * @param string|null          $usernameMd5 an MD5 hash as a hexadecimal string of
     *                                          the username or login name associated
     *                                          with the account
     *
     * @throws InvalidInputException if a value has the wrong type, or if
     *                               input validation is enabled and a value is
     *                               invalid or a key is unknown
     *
     * @return MinFraud A new immutable MinFraud object. This object is a clone
     *                  of the original with additional data.
     */
    public function withAccount(
        array $values = [],
        ?string $userId = null,
        ?string $usernameMd5 = null,
    ): self {
        if (\count($values) !== 0) {
            if (\func_num_args() !== 1) {
                throw new \InvalidArgumentException(
                    'You may only provide the $values array or named arguments, not both.',
                );
            }
            $userId = $this->removeString($values, 'user_id');
            $usernameMd5 = $this->remove($values, 'username_md5');

            $this->verifyEmpty($values);
        }

        if ($userId !== null) {
            $values['user_id'] = $userId;
        }

        if ($usernameMd5 !== null) {
            if (!preg_match('/\A[a-fA-F0-9]{32}\z/', $usernameMd5)) {
                $this->maybeThrowInvalidInputException("$usernameMd5 must be an MD5");
            }
            $values['username_md5'] = $usernameMd5;
        }

        $new = clone $this;
        $new->content['account'] = $values;

        return $new;
    }

    /**
     * This returns a `MinFraud` object with the `email` array set to
     * values provided. Existing `email` data will be replaced.
     *
     * @link https://dev.maxmind.com/minfraud/api-documentation/requests/?lang=en#schema--request--email
     *     minFraud email API docs
     *
     * @param array<string, mixed> $values                    An array of email data. The keys are the same as
     *                                                        the JSON keys. You may use either this or the named
     *                                                        arguments, but not both.
     * @param string|null          $address                   The email address used in the transaction.
     *                                                        This field must be a valid email address.
     * @param string|null          $domain                    The domain of the email address used in the
     *                                                        transaction. Do not include the `@` in this
     *                                                        field.
     * @param string|null          $verificationTime          The date and time that the end user
     *                                                        completed the most recent verification of
     *                                                        the email address, if known, in RFC 3339
     *                                                        date-time format. Set this only if
     *                                                        `$wasVerificationSuccessful` is `true`.
     *                                                        The time must not be before
     *                                                        1970-01-01T00:00:00Z or more than two days
     *                                                        in the future.
     * @param bool|null            $wasVerificationSuccessful Whether the end user has verified that
     *                                                        they control the email address, as of
     *                                                        the time of the event, for example by
     *                                                        confirming a link sent to the address.
     *                                                        Set this to `true` if your system
     *                                                        considers the email address verified
     *                                                        as of the time of the event. An
     *                                                        earlier completed verification still
     *                                                        counts, even if a newer attempt is
     *                                                        pending or failed. Set it to `false`
     *                                                        if the email address is not verified.
     *                                                        This includes one whose only
     *                                                        verification is pending or failed, and
     *                                                        one that you did not try to verify.
     *                                                        Omitting this is not equivalent to
     *                                                        `false`. If your system does not track
     *                                                        email verification, omit this.
     *
     * @throws InvalidInputException if a value has the wrong type, or if
     *                               input validation is enabled and a value is
     *                               invalid or a key is unknown
     *
     * @return MinFraud A new immutable MinFraud object. This object is a clone
     *                  of the original with additional data.
     */
    public function withEmail(
        array $values = [],
        ?string $address = null,
        ?string $domain = null,
        ?string $verificationTime = null,
        ?bool $wasVerificationSuccessful = null,
    ): self {
        if (\count($values) !== 0) {
            if (\func_num_args() !== 1) {
                throw new \InvalidArgumentException(
                    'You may only provide the $values array or named arguments, not both.',
                );
            }
            $address = $this->remove($values, 'address');
            $domain = $this->remove($values, 'domain');
            $verificationTime = $this->remove($values, 'verification_time');
            $wasVerificationSuccessful = $this->remove(
                $values,
                'was_verification_successful',
                ['boolean'],
            );

            $this->verifyEmpty($values);
        }

        if ($address !== null) {
            if (!filter_var($address, \FILTER_VALIDATE_EMAIL)
                && !preg_match('/\A[a-fA-F0-9]{32}\z/', $address)) {
                $this->maybeThrowInvalidInputException("$address is an invalid email address or MD5");
            }
            $values['address'] = $address;
        }

        if ($domain !== null) {
            if (!filter_var($domain, \FILTER_VALIDATE_DOMAIN, \FILTER_FLAG_HOSTNAME) || !str_contains($domain, '.')) {
                $this->maybeThrowInvalidInputException("$domain is an invalid domain name");
            }
            $values['domain'] = $domain;
        }

        if ($verificationTime !== null) {
            $this->verifyRfc3339DateTime($verificationTime);
            $values['verification_time'] = $verificationTime;
        }

        if ($wasVerificationSuccessful !== null) {
            $values['was_verification_successful'] = $wasVerificationSuccessful;
        }

        $new = clone $this;
        $new->content['email'] = $values;

        if ($this->hashEmail) {
            $new->content = Util::maybeHashEmail($new->content);
        }

        return $new;
    }

    /**
     * This returns a `MinFraud` object with the `billing` array set to
     * `$values`. Existing `billing` data will be replaced.
     *
     * @link https://dev.maxmind.com/minfraud/api-documentation/requests/?lang=en#schema--request--billing
     *     minFraud billing API docs
     *
     * @param array<string, mixed> $values                         An array of billing data. The keys are the same as
     *                                                             the JSON keys. You may use either this or the named
     *                                                             arguments, but not both.
     * @param string|null          $address                        The first line of the user's billing address
     * @param string|null          $address2                       The second line of the user's billing address
     * @param string|null          $city                           The city of the user's billing address
     * @param string|null          $company                        The company of the end user as provided in
     *                                                             their billing information
     * @param string|null          $country                        The two character ISO 3166-1 alpha-2 country
     *                                                             code of the user's billing address
     * @param string|null          $firstName                      The first name of the end user as provided
     *                                                             in their billing information
     * @param string|null          $lastName                       The last name of the end user as provided
     *                                                             in their billing information
     * @param string|null          $phoneCountryCode               The country code for phone number
     *                                                             associated with the user's billing
     *                                                             address. If you provide this
     *                                                             information then you must provide
     *                                                             at least one digit.
     * @param string|null          $phoneNumber                    The phone number without the country code
     *                                                             for the user's billing address. Punctuation
     *                                                             characters will be stripped. After
     *                                                             stripping punctuation characters, the
     *                                                             number must contain only digits.
     * @param string|null          $postal                         The postal code of the user's billing address
     * @param string|null          $region                         The ISO 3166-2 subdivision code for the user's
     *                                                             billing address
     * @param string|null          $phoneVerificationMethod        The method used for the most recent
     *                                                             completed verification of the billing
     *                                                             phone number: delivered_code, network, or
     *                                                             other. If the phone number is not
     *                                                             verified, you can set the method of the
     *                                                             most recent attempt if your system
     *                                                             records it. Do not set this if you did
     *                                                             not try to verify the phone number.
     * @param string|null          $phoneVerificationTime          The date and time that the end user
     *                                                             completed the most recent verification of
     *                                                             the billing phone number, if known, in
     *                                                             RFC 3339 date-time format. Set this only
     *                                                             if `$phoneWasVerificationSuccessful` is
     *                                                             `true`. The time must not be before
     *                                                             1970-01-01T00:00:00Z or more than two
     *                                                             days in the future.
     * @param bool|null            $phoneWasVerificationSuccessful Whether the end user has verified that
     *                                                             they control the billing phone number,
     *                                                             as of the time of the event. Set this
     *                                                             to `true` if your system considers the
     *                                                             phone number verified as of the time
     *                                                             of the event. An earlier completed
     *                                                             verification still counts, even if a
     *                                                             newer attempt is pending or failed.
     *                                                             Set it to `false` if the phone number
     *                                                             is not verified. This includes one
     *                                                             whose only verification is pending or
     *                                                             failed, and one that you did not try
     *                                                             to verify. Omitting this is not
     *                                                             equivalent to `false`. If your system
     *                                                             does not track phone verification,
     *                                                             omit this.
     *
     * @throws InvalidInputException if a value has the wrong type, or if
     *                               input validation is enabled and a value is
     *                               invalid or a key is unknown
     *
     * @return MinFraud A new immutable MinFraud object. This object is a clone
     *                  of the original with additional data.
     */
    public function withBilling(
        array $values = [],
        ?string $address = null,
        ?string $address2 = null,
        ?string $city = null,
        ?string $company = null,
        ?string $country = null,
        ?string $firstName = null,
        ?string $lastName = null,
        ?string $phoneCountryCode = null,
        ?string $phoneNumber = null,
        ?string $postal = null,
        ?string $region = null,
        ?string $phoneVerificationMethod = null,
        ?string $phoneVerificationTime = null,
        ?bool $phoneWasVerificationSuccessful = null,
    ): self {
        if (\count($values) !== 0 && \func_num_args() !== 1) {
            throw new \InvalidArgumentException(
                'You may only provide the $values array or named arguments, not both.',
            );
        }

        $new = clone $this;
        $new->content['billing'] = $this->addressValues(
            values: $values,
            address: $address,
            address2: $address2,
            city: $city,
            company: $company,
            country: $country,
            firstName: $firstName,
            lastName: $lastName,
            phoneCountryCode: $phoneCountryCode,
            phoneNumber: $phoneNumber,
            postal: $postal,
            region: $region,
            phoneVerificationMethod: $phoneVerificationMethod,
            phoneVerificationTime: $phoneVerificationTime,
            phoneWasVerificationSuccessful: $phoneWasVerificationSuccessful,
        );

        return $new;
    }

    /**
     * This returns a `MinFraud` object with the `shipping` array set to
     * the values provided. Existing `shipping` data will be replaced.
     *
     * @link https://dev.maxmind.com/minfraud/api-documentation/requests/?lang=en#schema--request--shipping
     *     minFraud shipping API docs
     *
     * @param array<string, mixed> $values                         An array of shipping data. The keys are the same as
     *                                                             the JSON keys. You may use either this or the named
     *                                                             arguments, but not both.
     * @param string|null          $company                        The company of the end user as provided in
     *                                                             their shipping information
     * @param string|null          $address                        The first line of the user's shipping address
     * @param string|null          $city                           The city of the user's shipping address
     * @param string|null          $region                         The ISO 3166-2 subdivision code for the user's
     *                                                             shipping address
     * @param string|null          $country                        The two character ISO 3166-1 alpha-2 country
     *                                                             code of the user's shipping address
     * @param string|null          $postal                         The postal code of the user's shipping address
     * @param string|null          $address2                       the second line of the shipping address
     * @param string|null          $deliverySpeed                  the delivery speed: same_day, overnight,
     *                                                             expedited, or standard
     * @param string|null          $firstName                      the recipient's first name
     * @param string|null          $lastName                       the recipient's last name
     * @param string|null          $phoneCountryCode               the phone country code, with 1 to 4 digits
     * @param string|null          $phoneNumber                    the recipient's phone number
     * @param string|null          $phoneVerificationMethod        The method used for the most recent
     *                                                             completed verification of the shipping
     *                                                             phone number: delivered_code, network, or
     *                                                             other. If the phone number is not
     *                                                             verified, you can set the method of the
     *                                                             most recent attempt if your system records
     *                                                             it. Do not set this if you did not try to
     *                                                             verify the phone number.
     * @param string|null          $phoneVerificationTime          The date and time that the end user
     *                                                             completed the most recent verification of
     *                                                             the shipping phone number, if known, in
     *                                                             RFC 3339 date-time format. Set this only
     *                                                             if `$phoneWasVerificationSuccessful` is
     *                                                             `true`. The time must not be before
     *                                                             1970-01-01T00:00:00Z or more than two days
     *                                                             in the future.
     * @param bool|null            $phoneWasVerificationSuccessful Whether the end user has verified that they
     *                                                             control the shipping phone number, as of the
     *                                                             time of the event. Set this to `true` if your
     *                                                             system considers the phone number verified as
     *                                                             of the time of the event. An earlier
     *                                                             completed verification still counts, even if
     *                                                             a newer attempt is pending or failed. Set it
     *                                                             to `false` if the phone number is not
     *                                                             verified. This includes one whose only
     *                                                             verification is pending or failed, and one
     *                                                             that you did not try to verify. Omitting this
     *                                                             is not equivalent to `false`. If your system
     *                                                             does not track phone verification, omit this.
     *
     * @throws InvalidInputException if a value has the wrong type, or if
     *                               input validation is enabled and a value is
     *                               invalid or a key is unknown
     *
     * @return MinFraud A new immutable MinFraud object. This object is
     *                  a clone of the original with additional data.
     */
    public function withShipping(
        array $values = [],
        ?string $address = null,
        ?string $address2 = null,
        ?string $city = null,
        ?string $company = null,
        ?string $country = null,
        ?string $deliverySpeed = null,
        ?string $firstName = null,
        ?string $lastName = null,
        ?string $phoneCountryCode = null,
        ?string $phoneNumber = null,
        ?string $postal = null,
        ?string $region = null,
        ?string $phoneVerificationMethod = null,
        ?string $phoneVerificationTime = null,
        ?bool $phoneWasVerificationSuccessful = null,
    ): self {
        if (\count($values) !== 0) {
            if (\func_num_args() !== 1) {
                throw new \InvalidArgumentException(
                    'You may only provide the $values array or named arguments, not both.',
                );
            }
            $deliverySpeed = $this->remove($values, 'delivery_speed');
        }

        $shipping = $this->addressValues(
            values: $values,
            address: $address,
            address2: $address2,
            city: $city,
            company: $company,
            country: $country,
            firstName: $firstName,
            lastName: $lastName,
            phoneCountryCode: $phoneCountryCode,
            phoneNumber: $phoneNumber,
            postal: $postal,
            region: $region,
            phoneVerificationMethod: $phoneVerificationMethod,
            phoneVerificationTime: $phoneVerificationTime,
            phoneWasVerificationSuccessful: $phoneWasVerificationSuccessful,
        );

        // Check after the address fields, so that type errors and unknown keys
        // are reported first.
        if ($deliverySpeed !== null) {
            if (!\in_array($deliverySpeed, ['same_day', 'overnight', 'expedited', 'standard'], true)) {
                $this->maybeThrowInvalidInputException("$deliverySpeed is not a valid delivery speed");
            }
            $shipping['delivery_speed'] = $deliverySpeed;
        }

        $new = clone $this;
        $new->content['shipping'] = $shipping;

        return $new;
    }

    /**
     * This returns a `MinFraud` object with the `payment` array set to
     * the values provided. Existing `payment` data will be replaced.
     *
     * @link https://dev.maxmind.com/minfraud/api-documentation/requests/?lang=en#schema--request--payment
     *     minFraud payment API docs
     *
     * @param array<string, mixed> $values        An array of payment data. The keys are the same as
     *                                            the JSON keys. You may use either this or the named
     *                                            arguments, but not both.
     * @param string|null          $declineCode   The decline code as provided by your
     *                                            payment processor. If the transaction
     *                                            was not declined, do not include this field.
     * @param string|null          $processor     The payment processor used for the transaction
     * @param bool|null            $wasAuthorized The authorization outcome from the payment
     *                                            processor. If the transaction has not yet been
     *                                            approved or denied, do not include this field.
     * @param string|null          $method        The payment method associated with the transaction.
     *                                            The valid values are:
     *                                            - `bank_debit`
     *                                            - `bank_redirect`
     *                                            - `bank_transfer`
     *                                            - `buy_now_pay_later`
     *                                            - `card`
     *                                            - `crypto`
     *                                            - `digital_wallet`
     *                                            - `gift_card`
     *                                            - `real_time_payment`
     *                                            - `rewards`
     *
     * @throws InvalidInputException if a value has the wrong type, or if
     *                               input validation is enabled and a value is
     *                               invalid or a key is unknown
     *
     * @return MinFraud A new immutable MinFraud object. This object is
     *                  a clone of the original with additional data.
     */
    public function withPayment(
        array $values = [],
        ?string $declineCode = null,
        ?string $processor = null,
        ?bool $wasAuthorized = null,
        ?string $method = null,
    ): self {
        if (\count($values) !== 0) {
            if (\func_num_args() !== 1) {
                throw new \InvalidArgumentException(
                    'You may only provide the $values array or named arguments, not both.',
                );
            }

            $declineCode = $this->removeString($values, 'decline_code');
            $method = $this->remove($values, 'method');
            $processor = $this->remove($values, 'processor');
            $wasAuthorized = $this->remove($values, 'was_authorized', ['boolean']);

            $this->verifyEmpty($values);
        }

        if ($declineCode !== null) {
            $values['decline_code'] = $declineCode;
        }

        if ($method !== null) {
            if (!\in_array($method, [
                'bank_debit',
                'bank_redirect',
                'bank_transfer',
                'buy_now_pay_later',
                'card',
                'crypto',
                'digital_wallet',
                'gift_card',
                'real_time_payment',
                'rewards',
            ], true)) {
                $this->maybeThrowInvalidInputException("$method is not a valid payment method");
            }
            $values['method'] = $method;
        }

        if ($processor !== null) {
            if (!\in_array($processor, [
                'adyen',
                'affirm',
                'afterpay',
                'altapay',
                'amazon_payments',
                'american_express_payment_gateway',
                'apple_pay',
                'aps_payments',
                'authorizenet',
                'balanced',
                'banquest',
                'beanstream',
                'bluepay',
                'bluesnap',
                'boacompra',
                'boku',
                'bpoint',
                'braintree',
                'cardknox',
                'cardpay',
                'cashfree',
                'ccavenue',
                'ccnow',
                'cetelem',
                'chase_paymentech',
                'checkout_com',
                'cielo',
                'collector',
                'commdoo',
                'compropago',
                'concept_payments',
                'conekta',
                'coregateway',
                'creditguard',
                'credorax',
                'cryptomus',
                'ct_payments',
                'cuentadigital',
                'curopayments',
                'cybersource',
                'dalenys',
                'dalpay',
                'datacap',
                'datacash',
                'dibs',
                'digital_river',
                'dlocal',
                'dotpay',
                'ebs',
                'ecomm365',
                'ecommpay',
                'elavon',
                'emerchantpay',
                'epay',
                'epayco',
                'eprocessing_network',
                'epx',
                'eway',
                'exact',
                'fat_zebra',
                'first_atlantic_commerce',
                'first_data',
                'fiserv',
                'g2a_pay',
                'global_payments',
                'gocardless',
                'google_pay',
                'heartland',
                'hipay',
                'ingenico',
                'interac',
                'internetsecure',
                'intuit_quickbooks_payments',
                'iugu',
                'klarna',
                'komoju',
                'lemon_way',
                'mastercard_payment_gateway',
                'mercadopago',
                'mercanet',
                'merchant_esolutions',
                'mirjeh',
                'mollie',
                'moneris_solutions',
                'neopay',
                'neosurf',
                'nmi',
                'oceanpayment',
                'oney',
                'onpay',
                'openbucks',
                'openpaymx',
                'optimal_payments',
                'orangepay',
                'other',
                'pacnet_services',
                'payconex',
                'payeezy',
                'payfast',
                'paygate',
                'paylike',
                'payment_express',
                'paymentwall',
                'payone',
                'paypal',
                'payplus',
                'paysafecard',
                'paysera',
                'paystation',
                'paytm',
                'paytrace',
                'paytrail',
                'payture',
                'payu',
                'payulatam',
                'payvision',
                'payway',
                'payza',
                'pinpayments',
                'placetopay',
                'posconnect',
                'princeton_payment_solutions',
                'psigate',
                'pxp_financial',
                'qiwi',
                'quickpay',
                'raberil',
                'razorpay',
                'rede',
                'redpagos',
                'rewardspay',
                'ryft',
                'safecharge',
                'sagepay',
                'securepay',
                'securetrading',
                'shopify_payments',
                'simplify_commerce',
                'skrill',
                'smartcoin',
                'smartdebit',
                'solidtrust_pay',
                'sps_decidir',
                'stripe',
                'summit_payments',
                'synapsefi',
                'systempay',
                'telerecargas',
                'towah',
                'transact_pro',
                'trustly',
                'trustpay',
                'tsys',
                'usa_epay',
                'vantiv',
                'verepay',
                'vericheck',
                'vindicia',
                'virtual_card_services',
                'vme',
                'vpos',
                'windcave',
                'wirecard',
                'worldpay',
                'yaadpay',
            ], true)) {
                $this->maybeThrowInvalidInputException("$processor is not a valid payment processor");
            }
            $values['processor'] = $processor;
        }

        if ($wasAuthorized !== null) {
            $values['was_authorized'] = $wasAuthorized;
        }

        $new = clone $this;
        $new->content['payment'] = $values;

        return $new;
    }

    /**
     * This returns a `MinFraud` object with the `credit_card` array set to
     * provided values. Existing `credit_card` data will be replaced.
     *
     * @link https://dev.maxmind.com/minfraud/api-documentation/requests/?lang=en#schema--request--credit-card
     *     minFraud credit_card API docs
     *
     * @param array<string, mixed> $values                An array of credit card data. The keys are the same as
     *                                                    the JSON keys. You may use either this or the named
     *                                                    arguments, but not both.
     * @param string|null          $avsResult             The address verification system (AVS) check
     *                                                    result, as returned to you by the credit card
     *                                                    processor
     * @param string|null          $bankName              The name of the issuing bank as provided by the
     *                                                    end user
     * @param string|null          $bankPhoneCountryCode  The phone country code for the
     *                                                    issuing bank as provided by the end
     *                                                    user
     * @param string|null          $bankPhoneNumber       The phone number, without the country
     *                                                    code, for the issuing bank as provided by
     *                                                    the end user
     * @param string|null          $country               The two character ISO 3166-1 alpha-2 country
     *                                                    code where the issuer of the card is located
     * @param string|null          $cvvResult             The card verification value (CVV) code as
     *                                                    provided by the payment processor
     * @param string|null          $issuerIdNumber        The issuer ID number for the credit card.
     *                                                    This is the first six or eight digits of
     *                                                    the credit card number. It identifies the
     *                                                    issuing bank.
     * @param string|null          $lastDigits            The last digits of the credit card number.
     *                                                    In most cases, you should send the last four
     *                                                    digits for `lastDigits`.
     * @param string|null          $token                 A token uniquely identifying the card
     * @param bool|null            $was3dSecureSuccessful Whether the outcome of 3-D Secure
     *                                                    verification was successful
     *
     * @throws InvalidInputException if a value has the wrong type, or if
     *                               input validation is enabled and a value is
     *                               invalid or a key is unknown
     *
     * @return MinFraud A new immutable MinFraud object. This object is a clone of
     *                  the original with additional data.
     */
    public function withCreditCard(
        array $values = [],
        ?string $avsResult = null,
        ?string $bankName = null,
        ?string $bankPhoneCountryCode = null,
        ?string $bankPhoneNumber = null,
        ?string $country = null,
        ?string $cvvResult = null,
        ?string $issuerIdNumber = null,
        ?string $lastDigits = null,
        ?string $token = null,
        ?bool $was3dSecureSuccessful = null,
    ): self {
        if (\count($values) !== 0) {
            if (\func_num_args() !== 1) {
                throw new \InvalidArgumentException(
                    'You may only provide the $values array or named arguments, not both.',
                );
            }

            $values = Util::cleanCreditCard($values);

            $avsResult = $this->remove($values, 'avs_result');
            $bankName = $this->removeString($values, 'bank_name');
            $bankPhoneCountryCode = $this->remove($values, 'bank_phone_country_code');
            $bankPhoneNumber = $this->removeString($values, 'bank_phone_number');
            $country = $this->remove($values, 'country');
            $cvvResult = $this->remove($values, 'cvv_result');
            $issuerIdNumber = $this->remove($values, 'issuer_id_number');
            $lastDigits = $this->remove($values, 'last_digits');
            $token = $this->remove($values, 'token');
            $was3dSecureSuccessful = $this->remove($values, 'was_3d_secure_successful', ['boolean']);

            $this->verifyEmpty($values);
        }

        if ($avsResult !== null) {
            if (\strlen($avsResult) !== 1) {
                $this->maybeThrowInvalidInputException('AVS result must be a string of length 1.');
            }
            $values['avs_result'] = $avsResult;
        }

        if ($bankName !== null) {
            $values['bank_name'] = $bankName;
        }

        if ($bankPhoneCountryCode !== null) {
            if (!preg_match('/\A[0-9]{1,4}\z/', $bankPhoneCountryCode)) {
                $this->maybeThrowInvalidInputException('Bank phone country code must be a string of 1 to 4 digits.');
            }

            $values['bank_phone_country_code'] = $bankPhoneCountryCode;
        }

        if ($bankPhoneNumber !== null) {
            $values['bank_phone_number'] = $bankPhoneNumber;
        }

        if ($country !== null) {
            $this->verifyCountryCode($country);
            $values['country'] = $country;
        }

        if ($cvvResult !== null) {
            if (\strlen($cvvResult) !== 1) {
                $this->maybeThrowInvalidInputException('CVV result must be a string of length 1.');
            }
            $values['cvv_result'] = $cvvResult;
        }

        if ($issuerIdNumber !== null) {
            if (!preg_match('/\A(?:[0-9]{6}|[0-9]{8})\z/', $issuerIdNumber)) {
                $this->maybeThrowInvalidInputException('Issuer ID number must be a string of 6 or 8 digits.');
            }
            $values['issuer_id_number'] = $issuerIdNumber;
        }

        if ($lastDigits !== null) {
            if (!preg_match('/\A(?:[0-9]{2}|[0-9]{4})\z/', $lastDigits)) {
                $this->maybeThrowInvalidInputException('Last digits must be a string of 2 or 4 digits.');
            }
            $values['last_digits'] = $lastDigits;
        }

        if ($token !== null) {
            if (!preg_match('/\A[\x21-\x7E]{1,255}\z/', $token)) {
                $this->maybeThrowInvalidInputException(
                    'Credit card token must be a string of 1 to 255 printable ASCII characters.',
                );
            }

            if (preg_match('/\A[0-9]{1,19}\z/', $token)) {
                $this->maybeThrowInvalidInputException(
                    'Credit card token cannot look like a card number or part of one.',
                );
            }

            $values['token'] = $token;
        }

        if ($was3dSecureSuccessful !== null) {
            $values['was_3d_secure_successful'] = $was3dSecureSuccessful;
        }

        $new = clone $this;
        $new->content['credit_card'] = $values;

        return $new;
    }

    /**
     * This returns a `MinFraud` object with the `custom_inputs` array set to
     * `$values`. Existing `custom_inputs` data will be replaced.
     *
     * @param array<mixed> $values the custom inputs to send in the request
     *
     * @throws InvalidInputException if input validation is enabled and a
     *                               key or value is invalid
     *
     * @return MinFraud A new immutable MinFraud object. This object is
     *                  a clone of the original with additional data.
     */
    public function withCustomInputs(array $values): self
    {
        if ($this->validateInput) {
            foreach ($values as $key => $value) {
                if (\is_string($value)) {
                    if (str_contains($value, "\n")) {
                        $this->maybeThrowInvalidInputException(
                            "$value is invalid. String custom input values must not contain newline characters.",
                        );
                    }
                    if ($value === '' || \strlen($value) > 255) {
                        $this->maybeThrowInvalidInputException(
                            "$value is invalid. String custom input values must have a length between 1 and 255.",
                        );
                    }
                } elseif (is_numeric($value)) {
                    if ($value < -1e13 + 1 || $value > 1e13 - 1) {
                        $this->maybeThrowInvalidInputException(
                            "$value is invalid. Numeric custom input values must be between -1e13 and 1e13.",
                        );
                    }
                } elseif (!\is_bool($value)) {
                    $this->maybeThrowInvalidInputException(
                        'Custom input values must be strings, numbers, or booleans. Received '
                        . get_debug_type($value) . '.',
                    );
                }

                if (!\is_string($key) || !preg_match('/\A[a-z0-9_]{1,25}\z/', $key)) {
                    $this->maybeThrowInvalidInputException(
                        "$key is invalid. Custom input keys must be alphanumeric and have 25 characters or less.",
                    );
                }
            }
        }

        $new = clone $this;
        $new->content['custom_inputs'] = $values;

        return $new;
    }

    /**
     * This returns a `MinFraud` object with the `order` array set to
     * the provided values. Existing `order` data will be replaced.
     *
     * @link https://dev.maxmind.com/minfraud/api-documentation/requests/?lang=en#schema--request--order
     *     minFraud order API docs
     *
     * @param array<string, mixed> $values         An array of order data. The keys are the same as the JSON keys.
     *                                             You may use either this or the named arguments, but not both.
     * @param string|null          $affiliateId    The ID of the affiliate where the order is coming from.
     *                                             No specific format is required.
     * @param float|null           $amount         The total order amount
     * @param string|null          $currency       The currency code for the order amount
     * @param string|null          $discountCode   The discount code applied to the order
     * @param bool|null            $hasGiftMessage Indicates if the order has a gift message
     * @param bool|null            $isGift         Indicates if the order is a gift
     * @param string|null          $referrerUri    The URI of the referring website
     * @param string|null          $subaffiliateId The ID of the sub-affiliate where the order is coming from.
     *                                             No specific format is required.
     *
     * @see https://support.maxmind.com/knowledge-base/articles/order-and-shopping-cart-inputs-minfraud
     *
     * @throws InvalidInputException if a value has the wrong type, or if
     *                               input validation is enabled and a value is
     *                               invalid or a key is unknown
     *
     * @return MinFraud A new immutable MinFraud object. This object is a clone of the original with additional data.
     */
    public function withOrder(
        array $values = [],
        ?string $affiliateId = null,
        ?float $amount = null,
        ?string $currency = null,
        ?string $discountCode = null,
        ?bool $hasGiftMessage = null,
        ?bool $isGift = null,
        ?string $referrerUri = null,
        ?string $subaffiliateId = null,
    ): self {
        if (\count($values) !== 0) {
            if (\func_num_args() !== 1) {
                throw new \InvalidArgumentException(
                    'You may only provide the $values array or named arguments, not both.',
                );
            }

            $affiliateId = $this->removeString($values, 'affiliate_id');
            $amount = $this->remove($values, 'amount', ['double', 'integer', 'numeric string']);
            $currency = $this->remove($values, 'currency');
            $discountCode = $this->removeString($values, 'discount_code');
            $hasGiftMessage = $this->remove($values, 'has_gift_message', ['boolean']);
            $isGift = $this->remove($values, 'is_gift', ['boolean']);
            $referrerUri = $this->remove($values, 'referrer_uri');
            $subaffiliateId = $this->removeString($values, 'subaffiliate_id');

            $this->verifyEmpty($values);
        }

        if ($affiliateId !== null) {
            $values['affiliate_id'] = $affiliateId;
        }

        if ($amount !== null) {
            if ($amount < 0) {
                $this->maybeThrowInvalidInputException("$amount must be greater than or equal to 0");
            }
            $values['amount'] = $amount;
        }

        if ($currency !== null) {
            if (!preg_match('/\A[A-Z]{3}\z/', $currency)) {
                $this->maybeThrowInvalidInputException("$currency is not a valid currency code");
            }
            $values['currency'] = $currency;
        }

        if ($discountCode !== null) {
            $values['discount_code'] = $discountCode;
        }

        if ($hasGiftMessage !== null) {
            $values['has_gift_message'] = $hasGiftMessage;
        }

        if ($isGift !== null) {
            $values['is_gift'] = $isGift;
        }

        if ($referrerUri !== null) {
            if (!filter_var($referrerUri, \FILTER_VALIDATE_URL)) {
                $this->maybeThrowInvalidInputException("$referrerUri is not a valid URL");
            }
            $values['referrer_uri'] = $referrerUri;
        }

        if ($subaffiliateId !== null) {
            $values['subaffiliate_id'] = $subaffiliateId;
        }

        $new = clone $this;
        $new->content['order'] = $values;

        return $new;
    }

    /**
     * This returns a `MinFraud` object with the provided values added to the
     * shopping cart array. Existing shopping cart data will be preserved.
     *
     * @link https://dev.maxmind.com/minfraud/api-documentation/requests/?lang=en#schema--request--shopping-cart
     *     minFraud shopping cart item API docs
     *
     * @param array<string, mixed> $values   An array of shopping cart data. The keys are the same
     *                                       as the JSON keys. You may use either this or the named
     *                                       arguments, but not both.
     * @param string|null          $category The category of the item. This can also be
     *                                       a hashed value; see below.
     * @param float|null           $price    The per-unit price of this item in the shopping
     *                                       cart. This should use the same currency as the
     *                                       order currency.
     * @param int|null             $quantity The quantity of the item in the shopping cart.
     *                                       The value must be a whole number.
     * @param string|null          $itemId   the identifier of the item in the shopping cart
     *
     * @throws InvalidInputException if a value has the wrong type, or if
     *                               input validation is enabled and a value is
     *                               invalid or a key is unknown
     *
     * @return MinFraud A new immutable MinFraud object. This object is a clone
     *                  of the original with additional data.
     */
    public function withShoppingCartItem(
        array $values = [],
        ?string $category = null,
        ?string $itemId = null,
        ?float $price = null,
        ?int $quantity = null,
    ): self {
        if (\count($values) !== 0) {
            if (\func_num_args() !== 1) {
                throw new \InvalidArgumentException(
                    'You may only provide the $values array or named arguments, not both.',
                );
            }

            $category = $this->removeString($values, 'category');

            $itemId = $this->removeString($values, 'item_id');

            $price = $this->remove($values, 'price', ['double', 'integer', 'numeric string']);
            $quantity = $this->remove($values, 'quantity', ['integer', 'numeric string']);

            $this->verifyEmpty($values);
        }

        if ($category !== null) {
            $values['category'] = $category;
        }

        if ($itemId !== null) {
            $values['item_id'] = $itemId;
        }

        if ($price !== null) {
            if ($price < 0) {
                $this->maybeThrowInvalidInputException("$price must be greater than or equal to 0");
            }
            $values['price'] = $price;
        }

        if ($quantity !== null) {
            if ($quantity < 0) {
                $this->maybeThrowInvalidInputException("$quantity must be greater than or equal to 0");
            }
            if (\is_string($quantity) && !preg_match('/\A\+?\d+\z/', $quantity)) {
                $this->maybeThrowInvalidInputException("$quantity must be a whole number");
            }
            $values['quantity'] = $quantity;
        }

        $new = clone $this;
        if (!isset($new->content['shopping_cart'])) {
            $new->content['shopping_cart'] = [];
        }
        $new->content['shopping_cart'][] = $values;

        return $new;
    }

    /**
     * This method performs a minFraud Score lookup using the request data in
     * the current object and returns a model object for minFraud Score.
     *
     * @throws InvalidInputException      when the request has missing or invalid
     *                                    data
     * @throws AuthenticationException    when there is an issue authenticating
     *                                    the request
     * @throws InsufficientFundsException when your account is out of funds
     * @throws InvalidRequestException    when the request is invalid for some
     *                                    other reason, e.g., invalid JSON in the POST.
     * @throws HttpException              when an unexpected HTTP error occurs
     * @throws \RuntimeException          with older web-service-common releases, if cURL setup fails
     * @throws WebServiceException        when another web service error occurs
     *
     * @return Score minFraud Score model object
     */
    public function score(): Score
    {
        return $this->post(Score::class, 'score');
    }

    /**
     * This method performs a minFraud Insights lookup using the request data
     * in the current object and returns a model object for minFraud Insights.
     *
     * @throws InvalidInputException      when the request has missing or invalid
     *                                    data
     * @throws AuthenticationException    when there is an issue authenticating
     *                                    the request
     * @throws InsufficientFundsException when your account is out of funds
     * @throws InvalidRequestException    when the request is invalid for some
     *                                    other reason, e.g., invalid JSON in the POST.
     * @throws HttpException              when an unexpected HTTP error occurs
     * @throws \RuntimeException          with older web-service-common releases, if cURL setup fails
     * @throws WebServiceException        when another web service error occurs
     *
     * @return Insights minFraud Insights model object
     */
    public function insights(): Insights
    {
        return $this->post(Insights::class, 'insights');
    }

    /**
     * This method performs a minFraud Factors lookup using the request data
     * in the current object and returns a model object for minFraud Factors.
     *
     * @throws InvalidInputException      when the request has missing or invalid
     *                                    data
     * @throws AuthenticationException    when there is an issue authenticating
     *                                    the request
     * @throws InsufficientFundsException when your account is out of funds
     * @throws InvalidRequestException    when the request is invalid for some
     *                                    other reason, e.g., invalid JSON in the POST.
     * @throws HttpException              when an unexpected HTTP error occurs
     * @throws \RuntimeException          with older web-service-common releases, if cURL setup fails
     * @throws WebServiceException        when another web service error occurs
     *
     * @return Factors minFraud Factors model object
     */
    public function factors(): Factors
    {
        return $this->post(Factors::class, 'factors');
    }

    /**
     * Builds the address array that withBilling() and withShipping() share.
     *
     * @param array<string, mixed> $values the array argument of the public
     *                                     method, without section-specific keys
     *
     * @throws InvalidInputException if a value has the wrong type, or if
     *                               input validation is enabled and a value is
     *                               invalid or a key is unknown
     *
     * @return array<string, mixed>
     */
    private function addressValues(
        array $values,
        ?string $address,
        ?string $address2,
        ?string $city,
        ?string $company,
        ?string $country,
        ?string $firstName,
        ?string $lastName,
        ?string $phoneCountryCode,
        ?string $phoneNumber,
        ?string $postal,
        ?string $region,
        ?string $phoneVerificationMethod,
        ?string $phoneVerificationTime,
        ?bool $phoneWasVerificationSuccessful,
    ): array {
        if (\count($values) !== 0) {
            $address = $this->removeString($values, 'address');
            $address2 = $this->removeString($values, 'address_2');
            $city = $this->removeString($values, 'city');
            $company = $this->removeString($values, 'company');
            $country = $this->remove($values, 'country');
            $firstName = $this->removeString($values, 'first_name');
            $lastName = $this->removeString($values, 'last_name');
            $phoneCountryCode = $this->remove($values, 'phone_country_code');
            $phoneNumber = $this->removeString($values, 'phone_number');
            $phoneVerificationMethod = $this->remove($values, 'phone_verification_method');
            $phoneVerificationTime = $this->remove($values, 'phone_verification_time');
            $phoneWasVerificationSuccessful = $this->remove(
                $values,
                'phone_was_verification_successful',
                ['boolean'],
            );
            $postal = $this->removeString($values, 'postal');
            $region = $this->remove($values, 'region');

            $this->verifyEmpty($values);
        }

        $fields = [];
        if ($address !== null) {
            $fields['address'] = $address;
        }

        if ($address2 !== null) {
            $fields['address_2'] = $address2;
        }

        if ($city !== null) {
            $fields['city'] = $city;
        }

        if ($company !== null) {
            $fields['company'] = $company;
        }

        if ($country !== null) {
            $this->verifyCountryCode($country);
            $fields['country'] = $country;
        }

        if ($firstName !== null) {
            $fields['first_name'] = $firstName;
        }

        if ($lastName !== null) {
            $fields['last_name'] = $lastName;
        }

        if ($phoneCountryCode !== null) {
            $this->verifyPhoneCountryCode($phoneCountryCode);
            $fields['phone_country_code'] = $phoneCountryCode;
        }

        if ($phoneNumber !== null) {
            $fields['phone_number'] = $phoneNumber;
        }

        if ($phoneVerificationMethod !== null) {
            if (!\in_array($phoneVerificationMethod, ['delivered_code', 'network', 'other'], true)) {
                $this->maybeThrowInvalidInputException(
                    "$phoneVerificationMethod is not a valid phone verification method",
                );
            }
            $fields['phone_verification_method'] = $phoneVerificationMethod;
        }

        if ($phoneVerificationTime !== null) {
            $this->verifyRfc3339DateTime($phoneVerificationTime);
            $fields['phone_verification_time'] = $phoneVerificationTime;
        }

        if ($phoneWasVerificationSuccessful !== null) {
            $fields['phone_was_verification_successful'] = $phoneWasVerificationSuccessful;
        }

        if ($postal !== null) {
            $fields['postal'] = $postal;
        }

        if ($region !== null) {
            $this->verifyRegionCode($region);
            $fields['region'] = $region;
        }

        return $values + $fields;
    }

    /**
     * @param string $class the model class name to use
     * @param string $path  the service path suffix to use
     *
     * @throws InvalidInputException      when the request has missing or invalid
     *                                    data
     * @throws AuthenticationException    when there is an issue authenticating the
     *                                    request
     * @throws InsufficientFundsException when your account is out of funds
     * @throws InvalidRequestException    when the request is invalid for some
     *                                    other reason, e.g., invalid JSON in the POST.
     * @throws HttpException              when an unexpected HTTP error occurs
     * @throws \RuntimeException          with older web-service-common releases, if cURL setup fails
     * @throws WebServiceException        when another web service error occurs
     *
     * @return mixed the model class for the service
     */
    private function post(string $class, string $path)
    {
        $url = self::$basePath . $path;

        $service = 'minFraud ' . ucfirst($path);

        return new $class(
            $this->client->post($service, $url, $this->content),
            $this->locales
        );
    }

    /**
     * @throws InvalidInputException if the value is invalid and input
     *                               validation is enabled
     */
    private function verifyRfc3339DateTime(string $dateTime): void
    {
        // The pattern is the format that the web service accepts. checkdate()
        // rejects dates that do not exist, such as February 30.
        $pattern = '/\A(\d{4})-(\d{2})-(\d{2})'
            . 'T(?:[01]\d|2[0-3]):[0-5]\d:[0-5]\d(\.\d+)?'
            . '(?:Z|[+-](?:[01]\d|2[0-3]):[0-5]\d)\z/';
        if (!preg_match($pattern, $dateTime, $matches)
            || !checkdate((int) $matches[2], (int) $matches[3], (int) $matches[1])
        ) {
            $this->maybeThrowInvalidInputException("$dateTime is not a valid RFC 3339 formatted datetime string");
        }
    }

    /**
     * @throws InvalidInputException if the value is invalid and input
     *                               validation is enabled
     */
    private function verifyCountryCode(string $country): void
    {
        if (!preg_match('/\A[A-Z]{2}\z/', $country)) {
            $this->maybeThrowInvalidInputException("$country is not a valid ISO 3166-1 country code");
        }
    }

    /**
     * @throws InvalidInputException if the value is invalid and input
     *                               validation is enabled
     */
    private function verifyPhoneCountryCode(string $phoneCountryCode): void
    {
        if (!preg_match('/\A[0-9]{1,4}\z/', $phoneCountryCode)) {
            $this->maybeThrowInvalidInputException('Phone country code must be a string of 1 to 4 digits.');
        }
    }

    /**
     * @throws InvalidInputException if the value is invalid and input
     *                               validation is enabled
     */
    private function verifyRegionCode(string $region): void
    {
        if (!preg_match('/\A[0-9A-Z]{1,4}\z/', $region)) {
            $this->maybeThrowInvalidInputException(
                "$region is not a valid ISO 3166-2 region code (without country prefix)",
            );
        }
    }
}

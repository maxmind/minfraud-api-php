CHANGELOG
=========

3.9.0
------------------

* Deprecated the `ipAddress` parameter and the `ip_address` key of
  `MaxMind\MinFraud\ReportTransaction::report()`. An IP address is a poor way
  to identify a transaction, because IP addresses are shared and change. Use
  `transactionId`, `minfraudId`, or `maxmindId` instead (`transaction_id`,
  `minfraud_id`, or `maxmind_id` in the array form). Passing an IP address
  now triggers a silenced `E_USER_DEPRECATED` error. The input will be removed
  in 4.0.0. If you pass `report()` arguments by position, switch to named
  arguments, because the removal shifts the position of later arguments.
* Deprecated `isHighRisk` in `MaxMind\MinFraud\Model\ShippingAddress`. The
  minFraud web service is removing the `shipping_address.is_high_risk` field
  from its responses. The property will be removed in 4.0.0.
* Updated the documentation for the email and phone verification inputs. Set
  `wasVerificationSuccessful` and `phoneWasVerificationSuccessful` to `true`
  if your system considers the email address or phone number verified as of
  the time of the event. Set them to `false` if it is not verified, for
  example if its only verification is pending or failed. If your system does
  not track verification, leave them unset. Set a verification time only when
  the value is `true`. This is a documentation change.

3.8.0 (2026-11-18)
------------------

* `with()` now rejects non-array sections and shopping cart items with
  `InvalidInputException`, including when input validation is disabled.
* Custom input validation now rejects integer keys and array or object values
  with `InvalidInputException` instead of a type error or conversion warning.
  When validation is disabled, these values pass through unchanged.
* A request value with the wrong type, such as an array where a string is
  expected, now causes an `InvalidInputException`, including when input
  validation is disabled. This applies to the array arguments of the
  `with*()` methods of `MaxMind\MinFraud`, except for custom inputs, and of
  `MaxMind\MinFraud\ReportTransaction::report()`. Before, with validation
  disabled, such a value caused a type error, a conversion warning, or an
  error, or was sent to the web service, depending on the field. A value with
  the right type that fails a check is still sent unchanged when validation
  is disabled.
* The order `amount`, shopping cart `price` and `quantity`, and device
  `session_age` inputs now accept numeric strings, such as `"12.50"`. They are
  sent unchanged, except `session_age`, which is converted to a number as
  before. A `session_age` string that is not numeric is now always rejected.
* The RFC 3339 check for the event `time` input now accepts any number of
  fractional second digits. Before, it rejected values with more than three
  digits, such as `2026-10-01T14:30:00.123456Z`.
* The RFC 3339 check for the event `time` input now rejects the values that
  the web service rejects. Before, it accepted out-of-range date and time
  values, such as `2026-02-30T10:00:00Z`, because PHP rolled them over. It
  also accepted time zone names, such as `EST`, offsets without a colon, such
  as `+0000`, and a lowercase `z`.
* The PHPDoc for the `with()` and `with*()` methods of `MaxMind\MinFraud` now
  lists the `InvalidInputException` they throw when input validation is
  enabled.
* Input validation now rejects a trailing newline in fields with a fixed
  format, such as country, region, and currency codes, the credit card
  `issuer_id_number`, custom input keys, and the minFraud ID of
  `MaxMind\MinFraud\ReportTransaction`. Before, it accepted values such as
  `"US\n"`.
* Added the `phone_verification_method`, `phone_was_verification_successful`,
  and `phone_verification_time` inputs to the `/billing` and `/shipping`
  objects. These describe the most recent verification of the billing or
  shipping phone number. Use them with `withBilling()` and `withShipping()` as
  array keys or as the `phoneVerificationMethod`,
  `phoneWasVerificationSuccessful`, and `phoneVerificationTime` named
  arguments. Omit `phone_was_verification_successful` if no verification was
  attempted.
* Added the `verification_time` and `was_verification_successful` inputs to
  the `/email` object. These describe the most recent verification of the
  email address. Use them with `withEmail()` as array keys or as the
  `verificationTime` and `wasVerificationSuccessful` named arguments. Omit
  `was_verification_successful` if no verification was attempted.
* Added `ryft` to the payment processor validation.
* The minimum version of `geoip2/geoip2` is now 3.5.0. `minfraud.phar`
  bundles this version or later. The 3.7.0 phar bundled `maxmind-db/reader`
  1.13.1, which lacks the decoder limits for crafted databases
  (GHSA-hj94-g986-h9r7). See the release notes for
  [geoip2/geoip2 3.5.0](https://github.com/maxmind/GeoIP2-php/releases/tag/v3.5.0).
* Most concrete classes that no other class extends are now marked `@final`.
  They will be `final` in the next major version. Static analyzers such as
  PHPStan report a class that extends them. These classes stay open:
  * `MaxMind\MinFraud\Model\Insights`, because
    `MaxMind\MinFraud\Model\Factors` extends it.
  * `MaxMind\MinFraud\Model\IpAddress` and
    `MaxMind\MinFraud\Model\RiskScoreReason`, until the next major version.
    With `@final`, PHPStan asks to narrow the `?array` return type of their
    `jsonSerialize()` methods to `array`. That change would break a subclass
    that overrides the method.

3.7.0 (2026-07-21)
------------------

* Added the `residential` property to the `anonymizer` object on
  `MaxMind\MinFraud\Model\IpAddress`. This is a `GeoIp2\Record\AnonymizerFeed`
  object providing residential proxy data for the network: `confidence`,
  `networkLastSeen`, and `providerName`. It may be populated even when no
  other anonymizer properties are set. This data is available from the
  minFraud Insights and Factors web services. `geoip2/geoip2` 3.4.0 is now
  required for this data.
* Added `tracking_token` to the `/device` request object. This is the
  token generated by the
  [Device Tracking Add-on](https://dev.maxmind.com/minfraud/track-devices)
  for explicit device linking.
* Added `fat_zebra` to the payment processor validation.
* Added `clear` to the valid values for the `tag` parameter on the Report
  Transaction API.

3.6.0 (2026-01-20)
------------------

* Added the `anonymizer` property to `MaxMind\MinFraud\Model\IpAddress`. This
  contains anonymizer data from the GeoIP2 Insights response, including VPN
  detection confidence, provider name, and network last seen date. This was
  previously available in the GeoIP2 library but not exposed in minFraud
  responses.
* Added `banquest`, `summit_payments`, and `yaadpay` to the payment processor
  validation.

3.5.0 (2025-11-20)
------------------

* Added support for new `/email/domain/` outputs in minFraud Insights and
  Factors responses:
  * `/email/domain/classification` - categorizes the email domain type
    (`business`, `education`, `government`, `isp_email`)
  * `/email/domain/risk` - risk score associated with the domain (0.01 to 99)
  * `/email/domain/volume` - activity level across the minFraud network
    (sightings per million)
  * `/email/domain/visit/has_redirect` - whether the domain redirects
  * `/email/domain/visit/last_visited_on` - date of last automated check
  * `/email/domain/visit/status` - domain status (`live`, `dns_error`,
    `network_error`, `http_error`, `parked`, `pre_development`)

3.4.0 (2025-11-20)
------------------

* Added `securepay` to the payment processor validation.
* Added `credit_application`, `fund_transfer`, and `sim_swap` to event type
  validation.
* Added the input `/event/party`. This is the party submitting the
  transaction.
* Added the input `/payment/method`. This is the payment method associated
  with the transaction.
* Updated `geoip2/geoip2` to 3.3.0, which includes new anonymizer and IP risk
  outputs.

3.3.0 (2025-05-23)
------------------

* Added support for the `/billing_phone/matches_postal` and
  `/shipping_phone/matches_postal` outputs. These are available as the
  `matchesPostal` property on `MaxMind\MinFraud\Model\Phone`.
* Added `cryptomus` to the payment processor validation.
* `\MaxMind\MinFraud` now implements `JsonSerializable`. This returns an
  array containing the contents of the request in a sub-array as well as
  the value of the `locales` and `hashEmail` options. Pull request by Noé
  Fleury. GitHub #193.

3.2.0 (2025-02-10)
------------------

* Added `epayco` to the payment processor validation.

3.2.0-beta.2 (2024-11-15)
-------------------------

* The minFraud Factors subscores have been deprecated. They will be removed
  in March 2025. Please see [our release notes](https://dev.maxmind.com/minfraud/release-notes/2024/#deprecation-of-risk-factor-scoressubscores)
  for more information.
* The type hints in the PHPDocs have been improved.

3.2.0-beta.1 (2024-09-06)
-------------------------

* Added support for the new risk reasons outputs in minFraud Factors. The risk
  reasons output codes and reasons are currently in beta and are subject to
  change. We recommend that you use these beta outputs with caution and avoid
  relying on them for critical applications.

3.1.0 (2024-07-08)
------------------

* Updated `MaxMind\MinFraud\ReportTransaction` to make the `ip_address`
  parameter optional. Now the `tag` and at least one of the following
  parameters must be supplied: `ipAddress`, `maxmindId`, `minfraudId`,
  `transactionId`.
* Added `billingPhone` and `shippingPhone` properties to the minFraud Insights
  and Factors response models. These contain objects with information about
  the respective phone numbers. Please see [our developer
  site](https://dev.maxmind.com/minfraud/api-documentation/responses/) for
  more information.
* Added `payconex` to the payment processor validation.

3.0.1 (2024-05-02)
------------------

* When calling `withDevice` with an array, an exception was incorrectly
  thrown if `user_agent` was set but `session_id` was not set. Reported by
  Gregor Kuhlmann. GitHub #172.

3.0.0 (2024-04-16)
------------------

* This library no longer uses `Respect\Validation`.
* The `with*` methods can now be used with named arguments instead of
  an array. This provides better editor completion, type checking,
  and documentation.
* Email normalization has been improved:
  * Equivalent domain names are now normalized when `hashEmail` is used.
    For example, `googlemail.com` will become `gmail.com`.
  * Periods are now removed from `gmail.com` email address local parts when
    `hashEmail` is used. For example, `f.o.o@gmail.com` will become
    `foo@gmail.com`.
  * Fastmail alias subdomain email addresses are now normalized when
    `hashEmail` is used. For example, `alias@user.fastmail.com` will become
    `user@fastmail.com`.
  * Additional `yahoo.com` email addresses now have aliases removed from
    their local part when `hashEmail` is used. For example,
    `foo-bar@yahoo.com` will become `foo@yahoo.com` for additional
    `yahoo.com` domains.
  * Duplicate `.com`s are now removed from email domain names when
    `hashEmail` is used. For example, `example.com.com` will become
    `example.com`.
  * Certain TLD typos are now normalized when `hashEmail` is used. For
    example, `example.comcom` will become `example.com`.
  * Additional `gmail.com` domain names with leading digits are now
    normalized when `hashEmail` is used. For example, `100gmail.com` will
    become `gmail.com`.
  * Additional `gmail.com` typos are now normalized when `hashEmail` is used.
    For example, `gmali.com` will become `gmail.com`.
  * When `hashEmail` is used, the local part of an email address is now
    normalized to NFC.
* Added `pxp_financial` and `trustpay` to the payment processor validation.

2.0.0 (2023-12-04)
------------------

* IMPORTANT: PHP 8.1 or greater is now required.
* BREAKING: Read-only properties are now used for the model class rather than
  magic methods.
* BREAKING: The `rawResponse` property on model classes has been removed. Use
  the `jsonSerialize` method instead.
* BREAKING: The inheritance hierarchy on model classes has changed.
* Updated `geoip2/geoip2` to version that includes the `isAnycast` property on
 `GeoIp2\Record\Traits`. This property is `true` if the IP address belongs to
  an [anycast network](https://en.wikipedia.org/wiki/Anycast). This is available
  in minFraud Insights and Factors.

1.23.0 (2023-03-06)
-------------------

* Fixed "creation of a dynamic property" deprecation warning on newer PHP
  versions. Reported by Andrey Lebedev. GitHub #145.
* Added `google_pay` to the payment processor validation.
* Added `placetopay` to the payment processor validation.

1.22.0 (2022-08-05)
-------------------

* The model class names are no longer constructed by concatenating strings.
  This change was made to improve support for tools like PHP-Scoper.
* Added `shopify_payments` to the payment processor validation.
* Box 4.0.1 is now used to generate the `geoip2.phar` file.

1.21.0 (2022-03-28)
-------------------

* Added the input `/credit_card/country`. This is the country where the issuer
  of the card is located. This may be passed instead of
  `/credit_card/issuer_id_number` if you do not wish to pass partial account
  numbers or if your payment processor does not provide them.
* Fixed PHP 8.1 deprecation warning in internal validation classes.

1.20.0 (2022-01-25)
-------------------

* Upgraded `geoip2/geoip2` to 2.12.0. This adds mobile country code (MCC)
  and mobile network code (MNC) to minFraud Insights and Factors responses.
  These are available at `$response->ipAddress->traits->mobileCountryCode` and
  `$response->ipAddress->traits->mobileNetworkCode`. We expect this data to be
  available by late January, 2022.
* `minfraud.phar` is now generated with Box 3.x.
* Added the following new values to the payment processor validation:
  * `boacompra`
  * `boku`
  * `coregateway`
  * `fiserv`
  * `neopay`
  * `neosurf`
  * `openbucks`
  * `paysera`
  * `payvision`
  * `trustly`
  * `windcave`
* The `/credit_card/last_4_digits` input has been deprecated in favor of
  `/credit_card/last_digits` and will be removed in a future release.
  `last_digits`/`last_4_digits` also now supports two digit values in
  addition to the previous four digit values.
* Eight digit `/credit_card/issuer_id_number` inputs are now supported in
  addition to the previously accepted six digit `issuer_id_number`. In most
  cases, you should send the last four digits for `last_digits`. If you send
  an `issuer_id_number` that contains an eight digit IIN, and if the credit
  card brand is not one of the following, you should send the last two digits
  for `last_digits`:
  * `Discover`
  * `JCB`
  * `Mastercard`
  * `UnionPay`
  * `Visa`

1.19.0 (2021-08-25)
-------------------

* Added `datacap` to the payment processor validation.
* Added `ruleLabel` to minFraud output `Disposition`.
* Added `was_3d_secure_successful` to `/credit_card` validation.

1.18.0 (2021-06-07)
-------------------

* Added the following new values to the payment processor validation:
  * `cardknox`
  * `creditguard`
  * `credorax`
  * `dlocal`
  * `onpay`
  * `safecharge`

1.17.0 (2021-02-02)
-------------------

* IMPORTANT: PHP 7.3 or greater is now required.
* The dependency `Respect\Validation` has been upgraded from 1.x to 2.1.
* The `with()` method on `MaxMind\MinFraud` may now be used when
  `device` and `shopping_cart` are not set.
* Added the following new values to the payment processor validation:
  * `apple_pay`
  * `aps_payments`
* You may now enable client-side email hashing by setting `hashEmail` to
  `true` in the `MaxMind\MinFraud` constructor's options parameter. When set,
  this normalizes the email address and sends an MD5 hash of it to the web
  service rather than the plain-text address. Note that the email domain will
  still be sent in plain text.
* Added support for the IP address risk reasons in the minFraud Insights and
  Factors responses. This is available at `->ipAddress->riskReasons`. It is
  an array of `MaxMind\MinFraud\Model\IpRiskReason` objects.

1.16.1 (2020-11-02)
-------------------

* `maxmind/web-service-common` has been updated to 0.8.1 to fix an issue when
  using the `reportTransaction` method. Reported by Dmitry Malashko. GitHub
  #99.

1.16.0 (2020-10-13)
-------------------

* Added `tsys` to the payment processor validation.
* The device IP address is no longer a required input.

1.15.0 (2020-10-01)
-------------------

* IMPORTANT: PHP 7.2 or greater is now required.
* Additional type hints have been added.
* Added the `isResidentialProxy` property to `GeoIp2\Record\Traits`.

1.14.0 (2020-08-05)
-------------------

* Added the following new values to the payment processor validation:
  * `cashfree`
  * `first_atlantic_commerce`
  * `komoju`
  * `paytm`
  * `razorpay`
  * `systempay`
* Added support for the `/subscores/device`, `/subscores/email_local_part` and
  `/subscores/shipping_address` outputs. They are exposed as the `device`,
  `emailLocalPart` and `shippingAddress` properties on
  `MaxMind\MinFraud\Model\Subscores`.

1.13.0 (2020-05-29)
-------------------

* Added support for the Report Transactions API. We encourage the use of this
  API as we use data received through this channel to continually improve the
  accuracy of our fraud detection algorithms.

1.12.0 (2020-04-06)
-------------------

* Added support for the new credit card output `/credit_card/is_business`.
  This indicates whether the card is a business card. It may be accessed via
  `$response->creditCard->isBusiness` on the minFraud Insights and Factors
  response objects.

1.11.0 (2020-03-26)
-------------------

* Added support for the new email domain output `/email/domain/first_seen`.
  This may be accessed via `$response->email->domain->firstSeen` on the
  minFraud Insights and Factors response objects.
* The validation of `/event/time` now allows sub-second RFC 3339 timestamps
  in the request.
* Added the following new values to the payment processor validation:
  * `cardpay`
  * `epx`

1.10.0 (2020-02-21)
-------------------

* Added support for the `/email/is_disposable` output. This is available as
  the `isDisposable` property on `MaxMind\MinFraud\Model\Email`.
* Updated the validation on `/order/amount` and `/shopping_cart/*/price` to
  allow 0. This was an inconsistency between this library and the web
  service. Reported by Sn0wCrack. GitHub #78.

1.9.0 (2019-12-12)
------------------

* PHP 5.6 is now required.
* The client-side validation for numeric custom inputs has been updated to
  match the server-side validation. The valid range is -9,999,999,999,999
  to 9,999,999,999,999. Previously, larger numbers were allowed.
* Added the following new values to the payment processor validation:
  * `affirm`
  * `afterpay`
  * `cetelem`
  * `dotpay`
  * `ecommpay`
  * `g2a_pay`
  * `interac`
  * `klarna`
  * `mercanet`
  * `paysafecard`
* Deprecated `emailTenure` and `ipTenure` properties in
  `MaxMind\MinFraud\Model\Subscores`.
* Deprecated `isHighRisk` property in `MaxMind\MinFraud\Model\GeoIp2Country`.

1.8.0 (2019-03-07)
------------------

* Added the following new values to the payment processor validation:
  * `datacash`
  * `gocardless`
  * `payeezy`
  * `paylike`
  * `payment_express`
  * `smartdebit`
  * `synapsefi`
* Be more explicit in the documentation about the fact that we create and
  return new MinFraud objects in each `->with*()` call.

1.7.0 (2018-04-10)
------------------

* Renamed MaxMind user ID to account ID in the code and added support for the
  new `ACCOUNT_ID_REQUIRED` error code.
* Added the following new values to the payment processor validation:
  * `ccavenue`
  * `ct_payments`
  * `dalenys`
  * `oney`
  * `posconnect`
* Added support for the `/device/local_time` output. This is exposed as
  the `localTime` property on `MaxMind\MinFraud\Model\Device`.
* Added support for the `/credit_card/is_virtual` output. This is exposed as
  the `isVirtual` property on `MaxMind\MinFraud\Model\CreditCard`.
* Added `payout_change` to the `/event/type` input validation.


1.6.0 (2018-01-19)
------------------

* Upgraded `geoip2/geoip2` dependency. This version adds the
  `isInEuropeanUnion` property to `MaxMind\MinFraud\Model\GeoIp2Country`
  and `GeoIp2\Record\RepresentedCountry`. This property is `true` if the
  country is a member state of the European Union.
* Added the following new values to the payment processor validation:
  * `cybersource`
  * `transact_pro`
  * `wirecard`

1.5.0 (2017-10-30)
------------------

* TLD validation is no longer performed when validating `/email/domain` in
  order to better accommodate new gTLDs that the validation library does
  not yet know about.
* Added the following new values to the payment processor validation:
  * `bpoint`
  * `checkout_com`
  * `emerchantpay`
  * `heartland`
  * `payway`
* Updated `geoip2/geoip2` dependency to add support for GeoIP2 Precision
  Insights anonymizer fields.

1.4.0 (2017-07-10)
------------------

* Added support for custom inputs. You may set up custom inputs from your
  account portal.
* Updated the docs for `MaxMind\MinFraud\Model\Address` now that
  `isPostalInCity` may be returned for addresses world-wide.
* The `firstSeen` was added to the `Email` response model. `session_age`
  and `session_id` inputs were added to `device` input validation.
* Added the following new values to the payment processor validation:
  * `american_express_payment_gateway`
  * `bluesnap`
  * `commdoo`
  * `curopayments`
  * `ebs`
  * `exact`
  * `hipay`
  * `lemon_way`
  * `oceanpayment`
  * `paymentwall`
  * `payza`
  * `securetrading`
  * `solidtrust_pay`
  * `vantiv`
  * `vericheck`
  * `vpos`

1.3.0 (2016-11-22)
------------------

* The disposition was added to the minFraud response models. This is used to
  return the disposition of the transaction as set by the custom rules for the
  account.

1.2.0 (2016-11-11)
------------------

* Allow `/credit_card/token` input.

1.1.1 (2016-10-17)
------------------

* Correctly set the IP address risk for the Score model. Previously, it
  always returned `null`.

1.1.0 (2016-10-11)
------------------

* Added the follow new values to the event type validation: `email_change` and
  `password_reset`.
* `isset()` on model attributes now returns the correct value.

1.0.0 (2016-09-15)
------------------

* First production release. No code changes.

0.6.2 (2016-08-17)
------------------

* Added the following new values to the payment processor validation:
  `concept_payments`, `ecomm365`, `orangepay`, and `pacnet_services`.
* Upgraded `maxmind/web-service-common` to 0.3.0. This version uses
  `composer/ca-bundle` rather than our own CA bundle.

0.6.1 (2016-06-10)
------------------

* Upgraded to `maxmind/web-service-common` that supports setting a HTTP proxy.

0.6.0 (2016-06-08)
------------------

* BREAKING CHANGE: `creditsRemaining` has been removed from the web service
  models and has been replaced by `queriesRemaining`.
* Added `queriesRemaining` and `fundsRemaining`. Note that `fundsRemaining`
  will not be returned by the web service until our new credit system is in
  place.
* `confidence` and `lastSeen` were added to the `Device` response model.

0.5.0 (2016-05-23)
------------------

* Added support for the minFraud Factors.
* Added IP address risk to the minFraud Score model.
* Implement `JsonSerializable`.
* Added the following new values to the payment processor validation:
  `ccnow`, `dalpay`, `epay` (replaces `epayeu`), `payplus`, `pinpayments`,
  `quickpay`, and `verepay`.

0.4.0 (2016-01-20)
------------------

* PHP 7 support was added. PHP 5.3 support was dropped.
* Previously an array within an array would incorrectly validate when using
  the `->with*` methods. This now correctly throws a validation exception.
* Added support for new minFraud Insights outputs. These are:
    * `/credit_card/brand`
    * `/credit_card/type`
    * `/device/id`
    * `/email/is_free`
    * `/email/is_high_risk`
* `input` on the `Warning` response model has been replaced with
  `inputPointer`. The latter is a JSON pointer to the input that caused the
  warning.

0.3.0 (2015-08-10)
------------------

* Add new `is_gift` and `has_gift_message` inputs to order object.
* Request keys with `null` values are no longer validated or sent to the web
  service.

0.2.2 (2015-07-21)
------------------

* Updated `maxmind/web-service-common` to version that fixes POST bug.

0.2.1 (2015-06-30)
------------------

* Updated `maxmind/web-service-common` to version with fixes for PHP 5.3 and
  5.4.

0.2.0 (2015-06-29)
------------------

* First beta release.

0.1.0 (2015-06-18)
------------------

* Initial release.

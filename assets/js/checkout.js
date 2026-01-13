/**
 * ActiveTrail Checkout Script
 *
 * @package ActiveTrail_WooCommerce
 * @since 1.0.0
 */

(function ($) {
	'use strict';

	var ActiveTrailCheckout = {

		/**
		 * Initialize
		 */
		init: function () {
			this.bindEvents();
			this.enhanceConsentField();
			this.enhanceRegistrationConsentField();
		},

		/**
		 * Bind events
		 */
		bindEvents: function () {
			// Handle consent checkbox changes
			$( document ).on( 'change', '#activetrail_consent', this.handleConsentChange );

			// Handle registration consent checkbox changes
			$( document ).on( 'change', '#activetrail_registration_consent', this.handleRegistrationConsentChange );

			// Handle checkout form updates
			$( document.body ).on( 'updated_checkout', this.onCheckoutUpdated );

			// Handle checkout validation
			$( document ).on( 'checkout_error', this.onCheckoutError );
		},

		/**
		 * Enhance consent field
		 */
		enhanceConsentField: function () {
			var $consentField = $( '#activetrail_consent' );

			if ($consentField.length) {
				// Add custom styling
				$consentField.closest( '.form-row' ).addClass( 'activetrail-consent-row' );

				// Track initial state
				this.trackConsentState( $consentField.is( ':checked' ) );
			}
		},

		/**
		 * Enhance registration consent field
		 */
		enhanceRegistrationConsentField: function () {
			var $consentField = $( '#activetrail_registration_consent' );

			if ($consentField.length) {
				// Add custom styling
				$consentField.closest( '.form-row' ).addClass( 'activetrail-consent-row' );

				// Track initial state
				this.trackRegistrationConsentState( $consentField.is( ':checked' ) );
			}
		},

		/**
		 * Handle consent checkbox change
		 */
		handleConsentChange: function () {
			var $checkbox = $( this );
			var isChecked = $checkbox.is( ':checked' );

			// Track consent change
			ActiveTrailCheckout.trackConsentState( isChecked );

			// Update UI if needed
			ActiveTrailCheckout.updateConsentUI( isChecked );
		},

		/**
		 * Handle registration consent checkbox change
		 */
		handleRegistrationConsentChange: function () {
			var $checkbox = $( this );
			var isChecked = $checkbox.is( ':checked' );

			// Track registration consent change
			ActiveTrailCheckout.trackRegistrationConsentState( isChecked );

			// Update UI if needed
			ActiveTrailCheckout.updateRegistrationConsentUI( isChecked );

			// For my-account page, use form submission instead of AJAX
			if (window.location.href.indexOf( 'my-account' ) > -1) {
				// Don't send AJAX, let the form handle it
				console.log( 'Consent checkbox changed on my-account page, will be handled by form submission' );
			} else {
				// Send AJAX request to update consent status if user is logged in
				if (typeof ActiveTrailAjax !== 'undefined') {
					ActiveTrailAjax.updateConsent(
						isChecked,
						function (response) {
							if (response.success) {
								console.log( 'Consent updated successfully' );
							} else {
								console.error( 'Failed to update consent:', response.data.message );
							}
						}
					);
				}
			}
		},

		/**
		 * Track consent state
		 */
		trackConsentState: function (consented) {
			// Store consent state for analytics
			if (typeof gtag !== 'undefined') {
				gtag(
					'event',
					'marketing_consent',
					{
						'consent_given': consented,
						'source': 'activetrail_checkout'
					}
				);
			}

			// Store in session storage for persistence
			try {
				sessionStorage.setItem( 'activetrail_consent', consented ? '1' : '0' );
			} catch (e) {
				// Session storage not available
			}
		},

		/**
		 * Track registration consent state
		 */
		trackRegistrationConsentState: function (consented) {
			// Store registration consent state for analytics
			if (typeof gtag !== 'undefined') {
				gtag(
					'event',
					'registration_marketing_consent',
					{
						'consent_given': consented,
						'source': 'activetrail_checkout'
					}
				);
			}

			// Store in session storage for persistence
			try {
				sessionStorage.setItem( 'activetrail_registration_consent', consented ? '1' : '0' );
			} catch (e) {
				// Session storage not available
			}
		},

		/**
		 * Update consent UI
		 */
		updateConsentUI: function (consented) {
			var $consentRow = $( '.activetrail-consent-row' );

			if (consented) {
				$consentRow.addClass( 'consented' ).removeClass( 'not-consented' );
			} else {
				$consentRow.addClass( 'not-consented' ).removeClass( 'consented' );
			}
		},

		/**
		 * Update registration consent UI
		 */
		updateRegistrationConsentUI: function (consented) {
			var $consentRow = $( '.activetrail-consent-row' );

			if (consented) {
				$consentRow.addClass( 'consented' ).removeClass( 'not-consented' );
			} else {
				$consentRow.addClass( 'not-consented' ).removeClass( 'consented' );
			}
		},

		/**
		 * Handle checkout updated
		 */
		onCheckoutUpdated: function () {
			// Re-enhance consent field after checkout update
			ActiveTrailCheckout.enhanceConsentField();
			ActiveTrailCheckout.enhanceRegistrationConsentField();
		},

		/**
		 * Handle checkout error
		 */
		onCheckoutError: function () {
			// Handle any checkout errors related to consent
			var $consentField = $( '#activetrail_consent' );

			if ($consentField.length) {
				// Highlight consent field if there's an error
				$consentField.closest( '.form-row' ).addClass( 'woocommerce-invalid' );
			}

			// Handle any registration errors related to consent
			var $registrationConsentField = $( '#activetrail_registration_consent' );

			if ($registrationConsentField.length) {
				// Highlight registration consent field if there's an error
				$registrationConsentField.closest( '.form-row' ).addClass( 'woocommerce-invalid' );
			}
		},

		/**
		 * Get consent status
		 */
		getConsentStatus: function () {
			var $consentField = $( '#activetrail_consent' );

			if ($consentField.length) {
				return $consentField.is( ':checked' );
			}

			return false;
		},

		/**
		 * Get registration consent status
		 */
		getRegistrationConsentStatus: function () {
			var $consentField = $( '#activetrail_registration_consent' );

			if ($consentField.length) {
				return $consentField.is( ':checked' );
			}

			return false;
		}
	};

	// Initialize when document is ready
	$( document ).ready(
		function () {
			ActiveTrailCheckout.init();
		}
	);

	// Make ActiveTrailCheckout globally available
	window.ActiveTrailCheckout = ActiveTrailCheckout;

})( jQuery );

<?php

namespace UnzerPayments\Gateways;

use Exception;
use UnzerPayments\Gateways\Blocks\DirectDebitBlock;
use UnzerPayments\Services\PaymentService;
use UnzerPayments\Traits\SavePaymentInstrumentTrait;
use UnzerPayments\Util;
use UnzerSDK\Resources\PaymentTypes\SepaDirectDebit;
use WC_Order;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class DirectDebit extends AbstractGateway {


	use SavePaymentInstrumentTrait;

	public $paymentTypeResource = SepaDirectDebit::class;
	const GATEWAY_ID            = 'unzer_direct_debit';
	const BLOCK_CLASS           = DirectDebitBlock::class;
	public $allowedCurrencies   = array( 'EUR' );
	public $method_title        = 'Unzer SEPA Direct Debit';
	public $method_description;
	public $title       = 'SEPA Direct Debit';
	public $description = '';
	public $id          = self::GATEWAY_ID;
	public $plugin_id;
	public $supports = array(
		'products',
		'refunds',
	);
	protected string $defaultMandateText;

	public function __construct() {
		$this->defaultMandateText = __(
			'By signing this mandate form, you authorize %merchant% to send instructions to your bank to debit your account and your bank to debit your account in accordance with the instructions from %merchant%.

Note: As part of your rights, you are entitled to a refund from your bank under the terms and conditions of your agreement with your bank. A refund must be claimed within 8 weeks starting from the date on which your account was debited. Your rights regarding this SEPA mandate are explained in a statement that you can obtain from your bank.

In case of refusal or rejection of direct debit payment I instruct my bank irrevocably to inform %merchant% or any third party upon request about my name, address and date of birth.',
			'unzer-payments'
		);
		parent::__construct();
		$this->method_title = __( 'Unzer SEPA Direct Debit', 'unzer-payments' );
		add_action( 'wp_enqueue_scripts', array( $this, 'payment_scripts' ) );
	}

	public function has_fields() {
		return true;
	}


	public function payment_fields() {
		$description = $this->get_description();
		if ( $description ) {
			echo wp_kses_post( wpautop( wptexturize( $description ) ) );
		}
		Util::getNonceField();
		$form = '
		
		 <input type="hidden" id="unzer-direct-debit-id" name="unzer-direct-debit-id" value=""/>
		 
            <div class="unzer-ui-container"></div>
         
            <template class="unzer-ui-template">
                <unzer-payment
                        id="unzer-sepa-payment-component"
                        publicKey="' . esc_attr( $this->get_public_key() ) . '"
                        locale="' . esc_attr( get_locale() ) . '"                
                >
                    <unzer-sepa-direct-debit id="unzer-sepa-direct-debit"></unzer-sepa-direct-debit>
                </unzer-payment>
            </template>     
        ';
		$html = $this->renderSavedInstrumentsSelection( $form );
		if ( $this->isSaveInstruments() && ! empty( $this->getSavedPaymentInstruments() ) ) {
			$html .= $this->getStoredMandateTemplate();
		}
		echo wp_kses( $html, $this->get_allowed_html_tags() );
	}

	protected function getStoredMandateTemplate(): string {
		return '
            <div class="unzer-sepa-stored-mandate-container"></div>
            <template class="unzer-sepa-stored-mandate-template">
                <unzer-payment publicKey="' . esc_attr( $this->get_public_key() ) . '" locale="' . esc_attr( get_locale() ) . '">
                    <unzer-sepa-mandate recurring="false"></unzer-sepa-mandate>
                </unzer-payment>
            </template>
        ';
	}

	public function get_form_fields() {
		return apply_filters(
			'wc_unzer_settings',
			array(

				'enabled'     => array(
					'title'       => __( 'Enable/Disable', 'unzer-payments' ),
					'label'       => __( 'Enable Unzer SEPA Direct Debit Payments', 'unzer-payments' ),
					'type'        => 'checkbox',
					'description' => '',
					'default'     => 'no',
				),
				'title'       => array(
					'title'       => __( 'Title', 'unzer-payments' ),
					'type'        => 'text',
					'description' => __( 'This controls the title which the user sees during checkout.', 'unzer-payments' ),
					'default'     => __( 'SEPA Direct Debit', 'unzer-payments' ),
				),
				'description' => array(
					'title'       => __( 'Description', 'unzer-payments' ),
					'type'        => 'text',
					'description' => __( 'This controls the description which the user sees during checkout.', 'unzer-payments' ),
					'default'     => '',
				),
				AbstractGateway::SETTINGS_KEY_SAVE_INSTRUMENTS => array(
					'title'       => __( 'Save bank details for registered customers', 'unzer-payments' ),
					'label'       => __( '&nbsp;', 'unzer-payments' ),
					'type'        => 'select',
					'description' => '',
					'default'     => 'no',
					'options'     => array(
						'no'  => __( 'No', 'unzer-payments' ),
						'yes' => __( 'Yes', 'unzer-payments' ),
					),
				),
			)
		);
	}

	public function process_payment( $order_id ) {
		$this->logger->debug( 'start payment for #' . $order_id . ' with ' . self::GATEWAY_ID );
		$return = array(
			'result' => 'success',
		);

		$savePaymentInstrument = ! empty( Util::getNonceCheckedPostValue( 'unzer-save-payment-instrument-' . $this->id ) );
		WC()->session->set( 'save_payment_instrument', $savePaymentInstrument );
		$transactionEditorFunction = null;

		$selectedSavedPaymentInstrument = Util::getNonceCheckedPostValue( static::GATEWAY_ID . '_payment_instrument' );

		$directDebitId = sanitize_text_field( wp_unslash( ! empty( $selectedSavedPaymentInstrument ) ? $selectedSavedPaymentInstrument : Util::getNonceCheckedPostValue( 'unzer-direct-debit-id' ) ) );
		$charge        = ( new PaymentService() )->performChargeForOrder( $order_id, $this, $directDebitId, $transactionEditorFunction );

		if ( ! ( $charge->isPending() || $charge->isSuccess() ) ) {
			throw new Exception( esc_html( $charge->getMessage()->getCustomer() ) );
		}
		if ( $charge->isSuccess() ) {
			$order = wc_get_order( $order_id );
			$order->payment_complete( $charge->getPayment()->getId() );
		} else {
			$this->set_order_transaction_number( wc_get_order( $order_id ), $charge->getPayment()->getId() );
		}
		$this->before_payment_redirect( $order_id );
		$return['redirect'] = $this->get_confirm_url( $order_id );
		return $return;
	}


	/**
	 * @param WC_Order $order
	 * @param float    $amount
	 * @throws Exception
	 */
	public function capture( WC_Order $order, $amount = null ) {
	}
}

<?php

namespace UnzerPayments\Controllers;

use UnzerPayments\Gateways\AbstractGateway;
use UnzerPayments\Gateways\OpenBanking;
use UnzerPayments\Gateways\Prepayment;
use UnzerPayments\Main;
use UnzerPayments\Services\DashboardService;
use UnzerPayments\Services\LogService;
use UnzerPayments\Services\OrderService;
use UnzerPayments\Services\PaymentService;
use UnzerPayments\Services\WebhookOrderLock;
use UnzerPayments\Util;
use UnzerSDK\Constants\WebhookEvents;
use UnzerSDK\Resources\Payment;

class WebhookController {


	const WEBHOOK_ROUTE_SLUG = 'unzer_webhook';

	const REGISTERED_EVENTS = array(
		WebhookEvents::CHARGE_CANCELED,
		WebhookEvents::AUTHORIZE_CANCELED,
		WebhookEvents::AUTHORIZE_SUCCEEDED,
		WebhookEvents::CHARGE_SUCCEEDED,
		WebhookEvents::PAYMENT_CHARGEBACK,
	);

	/**
	 * @var LogService
	 */
	private $logger;
	/**
	 * @var OrderService
	 */
	private $orderService;

	public function __construct() {
		$this->logger       = new LogService();
		$this->orderService = new OrderService();
	}

	public function receiveWebhook() {
		$data = json_decode( file_get_contents( 'php://input' ), true );

		if ( ! is_array( $data ) || ! isset( $data['event'] ) || ! is_string( $data['event'] ) ) {
			status_header( 400 );
			$this->renderJson( array( 'success' => false ) );
		}

		if ( ! in_array( $data['event'], self::REGISTERED_EVENTS, true ) ) {
			$this->renderJson(
				array(
					'success' => true,
					'msg'     => 'event not relevant',
				)
			);
		}

		if ( empty( $data['paymentId'] ) || ! is_string( $data['paymentId'] ) ) {
			status_header( 400 );
			$this->renderJson( array( 'success' => false ) );
		}

		// Allow checkout to finish persisting the payment ID before the first lookup.
		sleep( 2 );

		$orderId = $this->orderService->getOrderIdFromPaymentId( $data['paymentId'] );
		if ( empty( $orderId ) ) {
			$this->logger->warning( 'no order id for payment id in webhook event', array( 'event' => $data['event'] ) );
			return;
		}

		// Serialize callbacks for this order, including refund creation and duplicate deliveries.
		$lock = new WebhookOrderLock( $orderId );
		if ( ! $lock->acquire() ) {
			header( 'Retry-After: 10' );
			status_header( 503 );
			$this->renderJson( array( 'success' => false ) );
		}

		try {
			$success = $this->reconcileEvent( $data['event'], $data['paymentId'], $orderId, $lock );
		} catch ( \Throwable $e ) {
			$this->logger->warning( 'Webhook reconciliation failed', array( 'orderId' => $orderId ) );
			status_header( 503 );
			$success = false;
		} finally {
			$lock->release();
		}

		$this->renderJson( array( 'success' => $success ) );
	}

	private function reconcileEvent( $event, $requestedPaymentId, $orderId, WebhookOrderLock $lock ): bool {
		$order = wc_get_order( $orderId );
		if ( ! $order instanceof \WC_Order || ! AbstractGateway::isUnzerPaymentMethod( $order->get_payment_method() ) ) {
			return false;
		}

		$paymentId = $order->get_meta( Main::ORDER_META_KEY_PAYMENT_ID, true );
		if ( $paymentId !== $requestedPaymentId ) {
			return false;
		}

		// Only the locally stored ID goes to the merchant API. Never follow a webhook URL.
		$unzer   = ( new PaymentService() )->getUnzerManagerForOrder( $order );
		$payment = $unzer->fetchPayment( $paymentId );
		if ( $payment->getId() !== $paymentId || ! $this->matchesOrder( $payment, $order ) ) {
			$this->logger->warning( 'Webhook payment does not match order', array( 'orderId' => $orderId ) );
			return false;
		}

		$amount     = $payment->getAmount();
		$orderTotal = (float) $order->get_total();
		$fullAmount = $orderTotal > 0 && $amount->getTotal() === $orderTotal && $amount->getCanceled() === 0.0;

		switch ( $event ) {
			case WebhookEvents::CHARGE_CANCELED:
			case WebhookEvents::AUTHORIZE_CANCELED:
				$this->orderService->syncPaymentRefunds( $payment, $order, $lock );
				break;
			case WebhookEvents::AUTHORIZE_SUCCEEDED:
				$authorization = $payment->getAuthorization();
				if ( $payment->isPending() && $authorization && $authorization->isSuccess()
					&& $fullAmount && $amount->getCharged() === 0.0
					&& $authorization->getAmount() === $orderTotal ) {
					$lock->renew();
					$this->handleAuthorizeSucceeded( $paymentId, $orderId );
				}
				break;
			case WebhookEvents::CHARGE_SUCCEEDED:
				if ( $payment->isCompleted() && $fullAmount
					&& $amount->getCharged() === $orderTotal
					&& $order->get_meta( '_unzer_webhook_captured_payment' ) !== $paymentId ) {
					$lock->renew();
					$this->handleChargeSucceeded( $paymentId, $order );
				}
				break;
			case WebhookEvents::PAYMENT_CHARGEBACK:
				if ( $payment->isChargeBack() && $order->get_meta( '_unzer_webhook_chargeback_payment' ) !== $paymentId ) {
					$lock->renew();
					$this->handleChargeback( $paymentId, $orderId );
					$order->update_meta_data( '_unzer_webhook_chargeback_payment', $paymentId );
					$order->save_meta_data();
				}
				break;
		}
		return true;
	}

	protected function renderJson( array $data ) {
		header( 'Content-Type: application/json' );
		echo wp_json_encode( Util::escape_array_html( $data ) );
		die;
	}

	public function handleChargeback( $paymentId, $orderId ) {
		$this->logger->debug(
			'webhook handleChargeback',
			array(
				'paymentId' => $paymentId,
				'orderId'   => $orderId,
			)
		);
		$order = wc_get_order( $orderId );

		if ( $order ) {
			$orderStatus = get_option( 'unzer_chargeback_order_status' );
			$this->logger->debug(
				'chargeback order',
				array(
					'order'  => $order->get_id(),
					'status' => $orderStatus,
				)
			);
			if ( $orderStatus ) {
				$order->update_status( $orderStatus, __( 'Chargeback received', 'unzer-payments' ) );
			}
		} else {
			$this->logger->debug( 'no order for chargeback', array( 'orderId' => $orderId ) );
		}
		// trigger admin notice
		( new DashboardService() )->addError( 'chargeback', array( $orderId ) );
	}

	private function matchesOrder( Payment $payment, \WC_Order $order ): bool {
		$remoteOrderId = $payment->getOrderId();
		if ( empty( $remoteOrderId ) ) {
			$initial       = $payment->getInitialTransaction();
			$remoteOrderId = $initial ? $initial->getOrderId() : null;
		}
		return (string) $remoteOrderId === (string) $order->get_id()
			&& $payment->getAmount()->getCurrency() === $order->get_currency();
	}

	private function handleAuthorizeSucceeded( $paymentId, $orderId ) {
		$this->logger->debug(
			'webhook handleAuthorizeSucceeded',
			array(
				'paymentId' => $paymentId,
				'orderId'   => $orderId,
			)
		);
		$order = wc_get_order( $orderId );
		if ( empty( $order->get_transaction_id() ) ) {
			$this->orderService->setOrderAuthorized( $order, $paymentId );
		}
	}

	private function handleChargeSucceeded( $paymentId, $order ) {
		$this->logger->debug(
			'webhook handleChargeSucceeded',
			array(
				'paymentId' => $paymentId,
				'orderId'   => $order->get_id(),
			)
		);
		if ( ! $order->payment_complete( $paymentId ) ) {
			throw new \RuntimeException( 'Unable to complete payment' );
		}
		$order->update_meta_data( '_unzer_webhook_captured_payment', $paymentId );
		$order->set_transaction_id( $paymentId );
		if ( get_option( 'unzer_captured_order_status' ) ) {
			$update_order_status = true;
			if ( get_option( 'unzer_capture_order_status_lock' ) === 'yes' ) {
				if ( $order->get_meta( Main::ORDER_CHARGE_AUTOMATICALLY_DONE ) === 'yes' ) {
					$update_order_status = false;
				}
			}
			if ( get_option( 'unzer_capture_trigger_order_status' ) ) {
				$triggerStatus = str_replace(
					'wc-',
					'',
					get_option( 'unzer_capture_trigger_order_status' )
				);

				if (
					in_array(
						$order->get_payment_method(),
						array(
							Prepayment::GATEWAY_ID,
							OpenBanking::GATEWAY_ID,
						),
						true
					)
				) {
					$update_order_status = false;
				}
			}

			if ( $update_order_status ) {
				$order->set_status( str_replace( 'wc-', '', get_option( 'unzer_captured_order_status' ) ) );
			}
		}
		$order->save();
	}
}

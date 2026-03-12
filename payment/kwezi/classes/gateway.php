<?php
/**
 * Kwezi Payment Gateway - Main Class
 *
 * @package    paygw_kwezi
 * @copyright  2026 Kwezi Learn Platform
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace paygw_kwezi;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->dirroot . '/local/kwezi_core/lib.php');

/**
 * Kwezi payment gateway class
 */
class gateway extends \core_payment\gateway {
    
    /**
     * Configuration form for the gateway
     *
     * @return array
     */
    public static function get_supported_currencies(): array {
        return [
            'USD', 'EUR', 'GBP', 'CAD', 'AUD', 'JPY', 'CNY', 'INR', 'ZAR', 'NGN', 'KES'
        ];
    }

    /**
     * Process payment
     *
     * @param string $paymentarea Payment area
     * @param string $itemid Item ID
     * @param string $component Component
     * @param string $description Description
     * @param float $amount Amount
     * @param string $currency Currency code
     * @param array $surcharge Surcharge information
     * @return string The payment URL
     */
    public static function get_payable(string $paymentarea, string $itemid, 
                                       string $component, string $description,
                                       float $amount, string $currency,
                                       array $surcharge = []): string {
        global $CFG;
        
        // Return the payment processing URL
        return $CFG->wwwroot . '/payment/gateway/kwezi/pay.php?' . http_build_query([
            'component' => $component,
            'paymentarea' => $paymentarea,
            'itemid' => $itemid,
            'description' => $description,
            'amount' => $amount,
            'currency' => $currency,
        ]);
    }
}

/**
 * Process Stripe payment
 *
 * @param int $userid User ID
 * @param int $planid Subscription plan ID
 * @param float $amount Amount
 * @param string $currency Currency
 * @return array Payment result
 */
function kwezi_process_stripe_payment($userid, $planid, $amount, $currency = 'USD') {
    global $DB, $CFG;
    
    require_once($CFG->dirroot . '/local/kwezi_core/lib.php');
    
    $config = get_config('paygw_kwezi');
    
    // Initialize Stripe (this would use actual Stripe SDK in production)
    // For now, we'll create a mock implementation
    
    $payment = new \stdClass();
    $payment->user_id = $userid;
    $payment->subscription_id = null; // Will be set after subscription creation
    $payment->amount = $amount;
    $payment->currency = $currency;
    $payment->payment_method = 'stripe';
    $payment->status = 'pending';
    $payment->created_at = time();
    $payment->updated_at = time();
    
    $paymentid = $DB->insert_record('kwezi_payments', $payment);
    
    return [
        'success' => true,
        'payment_id' => $paymentid,
        'message' => 'Payment initiated'
    ];
}

/**
 * Process PayPal payment
 *
 * @param int $userid User ID
 * @param int $planid Subscription plan ID
 * @param float $amount Amount
 * @param string $currency Currency
 * @return array Payment result
 */
function kwezi_process_paypal_payment($userid, $planid, $amount, $currency = 'USD') {
    global $DB;
    
    $payment = new \stdClass();
    $payment->user_id = $userid;
    $payment->subscription_id = null;
    $payment->amount = $amount;
    $payment->currency = $currency;
    $payment->payment_method = 'paypal';
    $payment->status = 'pending';
    $payment->created_at = time();
    $payment->updated_at = time();
    
    $paymentid = $DB->insert_record('kwezi_payments', $payment);
    
    return [
        'success' => true,
        'payment_id' => $paymentid,
        'message' => 'Payment initiated'
    ];
}

/**
 * Complete payment and create subscription
 *
 * @param int $paymentid Payment ID
 * @param string $transactionid Gateway transaction ID
 * @return bool Success
 */
function kwezi_complete_payment($paymentid, $transactionid) {
    global $DB;
    
    $payment = $DB->get_record('kwezi_payments', ['id' => $paymentid]);
    if (!$payment) {
        return false;
    }
    
    // Get the plan (would be passed or stored with payment)
    // For now, assuming it's stored in metadata
    $metadata = json_decode($payment->metadata, true);
    $planid = $metadata['plan_id'] ?? 0;
    
    if (!$planid) {
        return false;
    }
    
    $plan = $DB->get_record('kwezi_subscription_plans', ['id' => $planid]);
    if (!$plan) {
        return false;
    }
    
    // Create subscription
    $subscription = new \stdClass();
    $subscription->user_id = $payment->user_id;
    $subscription->category_id = $plan->category_id;
    $subscription->plan_id = $planid;
    $subscription->start_date = time();
    $subscription->end_date = time() + ($plan->duration * 24 * 60 * 60);
    $subscription->status = 'active';
    $subscription->auto_renew = 1;
    $subscription->payment_id = $paymentid;
    $subscription->created_at = time();
    $subscription->updated_at = time();
    
    $subscriptionid = $DB->insert_record('kwezi_student_subscriptions', $subscription);
    
    // Update payment
    $payment->subscription_id = $subscriptionid;
    $payment->gateway_transaction_id = $transactionid;
    $payment->status = 'completed';
    $payment->updated_at = time();
    
    $DB->update_record('kwezi_payments', $payment);
    
    return true;
}

/**
 * Handle payment webhook from gateway
 *
 * @param string $gateway Gateway name (stripe/paypal)
 * @param array $data Webhook data
 * @return bool Success
 */
function kwezi_handle_payment_webhook($gateway, $data) {
    global $DB;
    
    // Verify webhook signature (implementation depends on gateway)
    
    switch ($gateway) {
        case 'stripe':
            return kwezi_handle_stripe_webhook($data);
        case 'paypal':
            return kwezi_handle_paypal_webhook($data);
        default:
            return false;
    }
}

/**
 * Handle Stripe webhook
 *
 * @param array $data Webhook data
 * @return bool
 */
function kwezi_handle_stripe_webhook($data) {
    // Process Stripe webhook events
    // charge.succeeded, charge.failed, subscription.updated, etc.
    return true;
}

/**
 * Handle PayPal webhook
 *
 * @param array $data Webhook data
 * @return bool
 */
function kwezi_handle_paypal_webhook($data) {
    // Process PayPal webhook events
    return true;
}

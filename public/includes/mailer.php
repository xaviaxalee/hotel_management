<?php
// public/includes/mailer.php
class Mailer {
    private $to;
    private $subject;
    private $message;
    private $headers;
    private $error_log;
    
    public function __construct() {
        $this->headers = "MIME-Version: 1.0\r\n";
        $this->headers .= "Content-type:text/html;charset=UTF-8\r\n";
        $this->headers .= "From: Grand Hotel <noreply@grandhotel.com>\r\n";
        $this->headers .= "Reply-To: reservations@grandhotel.com\r\n";
        
        // For local development, log emails instead of sending
        $this->error_log = dirname(__DIR__, 2) . '/storage/logs/mail.log';
    }
    
    /**
     * Send booking confirmation email
     */
    public function sendBookingConfirmation($booking, $room) {
        $this->to = $booking['guest_email'];
        $this->subject = "Booking Confirmation - Grand Hotel #" . $booking['booking_reference'];
        
        $this->message = $this->getConfirmationTemplate($booking, $room);
        
        return $this->send();
    }
    
    /**
     * Booking confirmation template
     */
    private function getConfirmationTemplate($booking, $room) {
        $check_in = date('F d, Y', strtotime($booking['check_in_date']));
        $check_out = date('F d, Y', strtotime($booking['check_out_date']));
        $site_url = "http://" . ($_SERVER['HTTP_HOST'] ?? 'localhost');
        
        return "
        <!DOCTYPE html>
        <html>
        <head>
            <style>
                body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                .header { background: #fe0000; color: white; padding: 20px; text-align: center; border-radius: 5px 5px 0 0; }
                .content { padding: 30px; background: #f9f9f9; }
                .booking-details { background: white; padding: 20px; border-radius: 5px; margin: 20px 0; }
                .detail-row { display: flex; justify-content: space-between; margin-bottom: 10px; }
                .footer { text-align: center; padding: 20px; color: #666; font-size: 12px; }
                .button { background: #fe0000; color: white; padding: 12px 30px; text-decoration: none; border-radius: 5px; display: inline-block; margin-top: 20px; }
                .info-box { background: #e7f3ff; border: 1px solid #b8daff; color: #004085; padding: 15px; border-radius: 5px; margin: 20px 0; }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    <h1>Grand Hotel</h1>
                    <p>Booking Confirmation</p>
                </div>
                
                <div class='content'>
                    <h2>Thank you for choosing Grand Hotel!</h2>
                    <p>Dear {$booking['guest_name']},</p>
                    <p>Your booking has been confirmed. Below are your booking details:</p>
                    
                    <div class='booking-details'>
                        <h3 style='margin-top:0; color: #fe0000;'>Booking Reference: #{$booking['booking_reference']}</h3>
                        
                        <div class='detail-row'>
                            <span><strong>Room:</strong> {$room['name']}</span>
                        </div>
                        
                        <div class='detail-row'>
                            <span><strong>Check-in:</strong> $check_in (2:00 PM)</span>
                            <span><strong>Check-out:</strong> $check_out (11:00 AM)</span>
                        </div>
                        
                        <div class='detail-row'>
                            <span><strong>Nights:</strong> {$booking['total_nights']}</span>
                            <span><strong>Guests:</strong> {$booking['adults']} Adult(s)</span>
                        </div>
                        
                        <div class='detail-row'>
                            <span><strong>Room Rate:</strong> $" . number_format($room['price_per_night'], 2) . "/night</span>
                            <span><strong>Total Amount:</strong> $" . number_format($booking['total_amount'], 2) . "</span>
                        </div>
                    </div>
                    
                    <div class='info-box'>
                        <strong>Important Information:</strong>
                        <ul style='margin-bottom:0;'>
                            <li>Please bring a valid ID for check-in</li>
                            <li>Check-in time: 2:00 PM</li>
                            <li>Check-out time: 11:00 AM</li>
                            <li>Free WiFi is available throughout the hotel</li>
                        </ul>
                    </div>
                    
                    " . (!empty($booking['special_requests']) ? "
                    <p><strong>Your Special Requests:</strong><br>
                    <em>" . nl2br(htmlspecialchars($booking['special_requests'])) . "</em></p>
                    " : "") . "
                    
                    <p style='text-align: center;'>
                        <a href='{$site_url}/public/my-bookings.php' class='button'>View My Bookings</a>
                    </p>
                    
                    <p>If you have any questions, please contact us at <a href='mailto:reservations@grandhotel.com'>reservations@grandhotel.com</a> or call +1 234 567 890.</p>
                </div>
                
                <div class='footer'>
                    <p>&copy; " . date('Y') . " Grand Hotel. All rights reserved.</p>
                    <p>123 Hotel Street, City | Tel: +1 234 567 890</p>
                    <p style='font-size:10px;'>This is an automated message, please do not reply directly.</p>
                </div>
            </div>
        </body>
        </html>
        ";
    }
    
    /**
     * Send the email with error handling
     */
    private function send() {
        // For local development without mail server, log the email
        if (!function_exists('mail') || strpos($_SERVER['SERVER_NAME'] ?? '', 'localhost') !== false) {
            return $this->logEmail();
        }
        
        // Try to send actual email
        try {
            $result = mail($this->to, $this->subject, $this->message, $this->headers);
            
            if (!$result) {
                $this->logEmail();
            }
            
            return $result;
        } catch (Exception $e) {
            $this->logEmail();
            return false;
        }
    }
    
    /**
     * Log email to file for development
     */
    private function logEmail() {
        $log_entry = date('Y-m-d H:i:s') . " - TO: {$this->to} - SUBJECT: {$this->subject}\n";
        $log_entry .= "HEADERS: {$this->headers}\n";
        $log_entry .= "MESSAGE: " . strip_tags($this->message) . "\n";
        $log_entry .= str_repeat('-', 80) . "\n";
        
        // Ensure directory exists
        $log_dir = dirname($this->error_log);
        if (!is_dir($log_dir)) {
            mkdir($log_dir, 0777, true);
        }
        
        file_put_contents($this->error_log, $log_entry, FILE_APPEND | LOCK_EX);
        
        // Also store in session for user feedback
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $_SESSION['mail_logged'] = "Email logged to file (development mode)";
        
        return true;
    }
}
?>
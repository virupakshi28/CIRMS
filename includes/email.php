<?php
class Email {
    private static $from;
    private static $fromName;
    private static $testMode;

    private static function initialize(): void {
        if (self::$from !== null) {
            return;
        }
        self::$from = envValue('MAIL_FROM', 'noreply@cirms.local');
        self::$fromName = envValue('MAIL_FROM_NAME', 'CIRMS System');
        self::$testMode = strtolower((string) envValue('MAIL_TEST_MODE', 'true')) === 'true';
    }
    
    public static function send($to, $subject, $body) {
        self::initialize();
        if (self::$testMode) {
            // In test mode, log the email instead of sending
            error_log("[EMAIL TEST] To: $to | Subject: $subject");
            return true;
        }
        
        $headers = [
            'From' => self::$fromName . ' <' . self::$from . '>',
            'MIME-Version' => '1.0',
            'Content-Type' => 'text/html; charset=UTF-8'
        ];
        
        $headerStr = '';
        foreach ($headers as $key => $value) {
            $headerStr .= "$key: $value\r\n";
        }
        
        return mail($to, $subject, $body, $headerStr);
    }
    
    public static function incidentAssigned($to, $incidentId, $incidentTitle, $assignedBy) {
        $subject = "New Incident Assigned: #$incidentId";
        $body = "
            <html>
            <head>
                <style>
                    body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                    .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                    .header { background: #1f6feb; color: white; padding: 20px; text-align: center; }
                    .content { padding: 20px; background: #f6f8fa; }
                    .button { display: inline-block; padding: 12px 24px; background: #1f6feb; color: white; text-decoration: none; border-radius: 6px; margin-top: 20px; }
                    .footer { padding: 20px; text-align: center; color: #666; font-size: 12px; }
                </style>
            </head>
            <body>
                <div class='container'>
                    <div class='header'>
                        <h2>🛡️ New Incident Assignment</h2>
                    </div>
                    <div class='content'>
                        <p>Hello,</p>
                        <p>You have been assigned to a new incident:</p>
                        <p><strong>Incident #{$incidentId}</strong></p>
                        <p><strong>Title:</strong> {$incidentTitle}</p>
                        <p><strong>Assigned by:</strong> {$assignedBy}</p>
                        <a href='" . BASE_URL . "analyst/update_incident.php?id={$incidentId}' class='button'>View Incident</a>
                    </div>
                    <div class='footer'>
                        <p>This is an automated message from the Cyber Incident Response Management System.</p>
                    </div>
                </div>
            </body>
            </html>
        ";
        return self::send($to, $subject, $body);
    }
    
    public static function incidentStatusChanged($to, $incidentId, $incidentTitle, $newStatus, $changedBy) {
        $subject = "Incident Status Updated: #$incidentId";
        $body = "
            <html>
            <head>
                <style>
                    body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                    .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                    .header { background: #1f6feb; color: white; padding: 20px; text-align: center; }
                    .content { padding: 20px; background: #f6f8fa; }
                    .status { padding: 10px; background: #e1f5fe; border-radius: 4px; margin: 10px 0; }
                    .button { display: inline-block; padding: 12px 24px; background: #1f6feb; color: white; text-decoration: none; border-radius: 6px; margin-top: 20px; }
                    .footer { padding: 20px; text-align: center; color: #666; font-size: 12px; }
                </style>
            </head>
            <body>
                <div class='container'>
                    <div class='header'>
                        <h2>📊 Incident Status Update</h2>
                    </div>
                    <div class='content'>
                        <p>Hello,</p>
                        <p>The status of an incident has been updated:</p>
                        <p><strong>Incident #{$incidentId}</strong></p>
                        <p><strong>Title:</strong> {$incidentTitle}</p>
                        <div class='status'>
                            <strong>New Status:</strong> " . ucfirst(str_replace('_', ' ', $newStatus)) . "
                        </div>
                        <p><strong>Updated by:</strong> {$changedBy}</p>
                        <a href='" . BASE_URL . "analyst/update_incident.php?id={$incidentId}' class='button'>View Incident</a>
                    </div>
                    <div class='footer'>
                        <p>This is an automated message from the Cyber Incident Response Management System.</p>
                    </div>
                </div>
            </body>
            </html>
        ";
        return self::send($to, $subject, $body);
    }
    
    public static function passwordReset($to, $token) {
        $resetLink = BASE_URL . 'reset_password.php?token=' . $token;
        $subject = "Password Reset Request";
        $body = "
            <html>
            <head>
                <style>
                    body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                    .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                    .header { background: #1f6feb; color: white; padding: 20px; text-align: center; }
                    .content { padding: 20px; background: #f6f8fa; }
                    .button { display: inline-block; padding: 12px 24px; background: #1f6feb; color: white; text-decoration: none; border-radius: 6px; margin-top: 20px; }
                    .footer { padding: 20px; text-align: center; color: #666; font-size: 12px; }
                </style>
            </head>
            <body>
                <div class='container'>
                    <div class='header'>
                        <h2>🔐 Password Reset</h2>
                    </div>
                    <div class='content'>
                        <p>Hello,</p>
                        <p>You requested a password reset for your CIRMS account.</p>
                        <p>Click the button below to reset your password:</p>
                        <a href='{$resetLink}' class='button'>Reset Password</a>
                        <p style='margin-top: 20px; font-size: 12px; color: #666;'>This link will expire in 1 hour.</p>
                        <p style='font-size: 12px; color: #666;'>If you did not request this, please ignore this email.</p>
                    </div>
                    <div class='footer'>
                        <p>This is an automated message from the Cyber Incident Response Management System.</p>
                    </div>
                </div>
            </body>
            </html>
        ";
        return self::send($to, $subject, $body);
    }
    
    public static function sendOTP($to, $otp) {
        $subject = "Your Password Reset OTP";
        $body = "
            <html>
            <head>
                <style>
                    body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                    .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                    .header { background: #1f6feb; color: white; padding: 20px; text-align: center; }
                    .content { padding: 20px; background: #f6f8fa; }
                    .otp { font-size: 48px; font-weight: bold; letter-spacing: 8px; text-align: center; color: #1f6feb; margin: 30px 0; }
                    .footer { padding: 20px; text-align: center; color: #666; font-size: 12px; }
                </style>
            </head>
            <body>
                <div class='container'>
                    <div class='header'>
                        <h2>🔐 Password Reset OTP</h2>
                    </div>
                    <div class='content'>
                        <p>Hello,</p>
                        <p>Your One-Time Password (OTP) for password reset is:</p>
                        <div class='otp'>{$otp}</div>
                        <p>This OTP will expire in 10 minutes.</p>
                        <p>Use this OTP on the reset password page to change your password.</p>
                        <p style='font-size: 12px; color: #666;'>If you did not request this, please ignore this email.</p>
                    </div>
                    <div class='footer'>
                        <p>This is an automated message from the Cyber Incident Response Management System.</p>
                    </div>
                </div>
            </body>
            </html>
        ";
        
        if (self::$testMode) {
            // In test mode, log the OTP and return it
            error_log("[EMAIL TEST - OTP] To: $to | OTP: $otp");
            return $otp; // Return OTP for testing
        }
        
        return self::send($to, $subject, $body);
    }
}

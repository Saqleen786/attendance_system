<?php
// config/sms_config.php - Updated with your NEW API key
class SMSConfig {
    // Your NEW Fast2SMS API Key
    private $fast2smsApiKey = 'e1U1aH5crHsRsJnjeJIxx9HswnBH4vXZkHsad2keQBJHVxGSQhHwLLU14q77';
    private $fast2smsSenderId = 'FSTSMS';
    private $gateway = 'fast2sms';
    private $testMode = false;
    
    public function sendSMS($phoneNumber, $message) {
        $phoneNumber = preg_replace('/[^0-9]/', '', $phoneNumber);
        
        if(strlen($phoneNumber) != 10) {
            return ['success' => false, 'message' => 'Invalid phone number. Must be 10 digits.'];
        }
        
        if($this->gateway == 'fast2sms') {
            return $this->sendViaFast2SMS($phoneNumber, $message);
        } else {
            return $this->sendTestMode($phoneNumber, $message);
        }
    }
    
    private function sendViaFast2SMS($phoneNumber, $message) {
        $url = "https://www.fast2sms.com/dev/bulkV2";
        $data = [
            'authorization' => $this->fast2smsApiKey,
            'route' => 'q',
            'message' => $message,
            'numbers' => $phoneNumber,
            'sender_id' => $this->fast2smsSenderId,
            'language' => 'english'
        ];
        
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        if($httpCode == 200) {
            $result = json_decode($response, true);
            if(isset($result['return']) && $result['return'] == true) {
                return ['success' => true, 'message' => 'SMS sent successfully'];
            } else {
                $error_msg = isset($result['message']) ? $result['message'] : 'Unknown error';
                return ['success' => false, 'message' => $error_msg];
            }
        }
        
        return ['success' => false, 'message' => 'Failed to send SMS'];
    }
    
    private function sendTestMode($phoneNumber, $message) {
        return ['success' => true, 'message' => "TEST MODE: Would send to $phoneNumber"];
    }
    
    public function setGateway($gateway) {
        $this->gateway = $gateway;
        return $this;
    }
    
    public function setTestMode($mode) {
        $this->testMode = $mode;
        return $this;
    }
}
?>
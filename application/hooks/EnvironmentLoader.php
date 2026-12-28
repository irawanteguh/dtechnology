<?php

    class EnvironmentLoader {
        protected static $appInstance;
        public static $environmentSettings;

        public static function loadEnvironment() {
            if (session_status() == PHP_SESSION_NONE) {
                session_start();
            }

            self::$appInstance = get_instance();
            self::$appInstance->load->model("Modelroot");
            
            $orgId = self::$appInstance->session->userdata('orgid');
            self::$environmentSettings = self::$appInstance->Modelroot->environment($orgId);

            if (!empty(self::$environmentSettings)) {
                foreach (self::$environmentSettings as $setting) {
                    if (!defined($setting['ENVIRONMENT_NAME'])) {
                        define($setting['ENVIRONMENT_NAME'], $setting['PROD']);
                    }
                }
            } else {
                log_message('error', 'No environment settings found for the specified parameters.');
            }
        }
    }

?>

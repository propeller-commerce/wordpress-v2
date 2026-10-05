<?php

namespace Propeller\Includes\Model;

if ( ! defined( 'ABSPATH' ) ) exit;

use stdClass;

class SessionModel {
    public function __construct() {
        
    }

    public function start_session() {
        // siteId is deprecated and ignored by the API.
        $gql = '
            mutation WPSessionStartMutation {
                startSession {
                    session {
                        ... WPSessionFragment
                    }
                }
            }
        ';

        $queries = [
            UserModel::session_fragment()->query,
            $gql
        ];

        $return = new stdClass();
        $return->query = implode("\n\n", $queries);
        $return->variables = [];

        return $return;
    }
}
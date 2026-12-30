<?php
/**
 * Sign-in with Google, GitHub and others, on the package league/oauth2-client. It keeps what must match when the visitor comes back
 */
class SocialLogin
{
    public static function start($provider, $name, $scopes = []){
        //Sends the visitor to the other site and ends the request. $name is a word of your own for it, the same as in finish()
        $url = $provider->getAuthorizationUrl($scopes ? ["scope" => $scopes] : []);
        Session::set(self::key($name), [
            "state" => $provider->getState(),
            "pkce"  => method_exists($provider, "getPkceCode") ? $provider->getPkceCode() : null,
            "until" => time() + 600
        ]);
        redirectAndExit($url);
    }
    public static function finish($provider, $name){
        /**
         * For the address the visitor comes back to
         * @return array|null id, details and token, or null when the sign-in was refused, is too old or was not started here
         */
        $kept = Session::get(self::key($name));
        unset($_SESSION[self::key($name)]); //it works once
        $code  = $_GET["code"] ?? null;
        $state = $_GET["state"] ?? null;
        if (!is_array($kept) || empty($kept["state"]) || $kept["until"] < time() || !is_string($state) || !hash_equals((string) $kept["state"], $state)) return null;
        if (!is_string($code) || $code === "") return null; //the visitor said no

        if (getenv("ZLIGHT_TESTING")){ //a test must not reach the other site, and answers for it
            $given = TestServer::answerFor("GET", "social-login:{$name}", [], null)->json();
            return ["id" => (string) $given["id"], "details" => $given["details"] ?? [], "token" => $given["token"] ?? "test"];
        }
        try {
            if ($kept["pkce"] !== null) $provider->setPkceCode($kept["pkce"]);
            $token = $provider->getAccessToken("authorization_code", ["code" => $code]);
            $owner = $provider->getResourceOwner($token);
            $id    = (string) $owner->getId();
            if ($id === "") throw new UnexpectedValueException("the answer has no id");
            return ["id" => $id, "details" => $owner->toArray(), "token" => $token->getToken()];
        } catch (\Exception $problem) {
            error_log("Sign-in with {$name} failed: ".Mail::oneLine($problem->getMessage()));
            return null;
        }
    }
    private static function key($name){
        return "social-login {$name}";
    }
}
?>
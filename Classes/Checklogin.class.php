<?php
/**
 * Checklogin
 * @category Authorization
 * @package printerclub
 * @author Matthias Schaffer <@fellwell5>
 */
use Auth0\SDK\Auth0;
use Auth0\SDK\API\Management;
use \Auth0\SDK\API\Authentication;

/**
 * Checklogin
 * @category Authorization
 * @package printerclub
 * @author Matthias Schaffer <@fellwell5>
 */
class Checklogin {
    public $auth0;
    public $userInfo;
    
    /**
     * __construct
     *
     * @return void
     */
    function __construct($ignore_login = false)
    {
        $this->auth0 = new Auth0(
            [
                'domain' => $_ENV["Auth0_Domain"],
                'client_id' => $_ENV["Auth0_ClientID"],
                'client_secret' => $_ENV["Auth0_ClientSecret"],
                'redirect_uri' => $_ENV["Auth0_RedirectURI"],
                'scope' => 'openid profile email'
            ]
        );
        $this->userInfo = $this->auth0->getUser();

        if (!$this->userInfo && !$ignore_login) {
            // We have no user info
            $this->auth0->login();
        }
    }
    
    /**
     * IsLoggedIn
     *
     * @return void
     */
    function isLoggedIn()
    {
        return ($this->userInfo);
    }
    
    /**
     * getUserID
     *
     * @return int
     */
    function getUserID()
    {   
        if(!isset($_SESSION["user_id"])) return null;
        return ($_SESSION["user_id"]) ? $_SESSION["user_id"] : null ;
    }
    
    /**
     * Logout
     *
     * @return void
     */
    function logout()
    {
        $this->auth0->logout();
        $return_to = (empty($_ENV["Auth0_LogoutURI"])) ? ((isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://$_SERVER[HTTP_HOST]") : $_ENV["Auth0_LogoutURI"];
        $logout_url = sprintf('https://%s/v2/logout?client_id=%s&returnTo=%s', $_ENV["Auth0_Domain"], $_ENV["Auth0_ClientID"], urlencode($return_to));
        header('Location: ' . $logout_url);
        die();
    }
    
    /**
     * GetMgmtAccessToken
     *
     * @return void
     */
    function getMgmtAccessToken()
    {
        if(!empty($_SESSION["Auth0_Mgmt_Access_Token"])){
            return $_SESSION["Auth0_Mgmt_Access_Token"];
        }

        $auth0_api = new Authentication(
            $_ENV["Auth0_Domain"],
            $_ENV["Auth0_Mgmt_ClientID"]
        );
        
        $config = [
            'client_secret' => $_ENV["Auth0_Mgmt_ClientSecret"],
            'client_id' => $_ENV["Auth0_Mgmt_ClientID"],
            'audience' => $_ENV["Auth0_Mgmt_Audience"],
        ];
        
        try {
            $result = $auth0_api->client_credentials($config);
        } catch (Exception $e) {
            die($e->getMessage());
        }
        
        return $result["access_token"];
    }
    
    /**
     * IsSuperAdmin
     *
     * @param  mixed $mgmt_access_token
     * @return void
     */
    function isSuperAdmin(?string $mgmt_access_token = null)
    {
        if ($mgmt_access_token == null) {
            // Kein Token bekommen, wir holen uns unser eigenes
            $mgmt_access_token = $this->getMgmtAccessToken();
        }
        $mgmt_api = new Management($mgmt_access_token, $_ENV["Auth0_Domain"]);
        
        $results = $mgmt_api->users()->getRoles($this->userInfo["sub"]);
        $super_admin = false;
        foreach ($results as $role) {
            if ($role["name"] == "Super Administrator") {
                $super_admin = true;
            }
        }
        if ($super_admin) {
            $_SESSION["Auth0_Mgmt_Access_Token"] = $mgmt_access_token;
        }
        
        return $super_admin;
    }
}
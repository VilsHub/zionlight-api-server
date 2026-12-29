<?php
use PHPMailer\PHPMailer\PHPMailer;

/**
 * One message, sent through the mail server of .env. Without a server it becomes a file in logs/mail, except in production
 */
class Mail
{
    private $to = [], $cc = [], $bcc = [], $replyTo = [], $files = [];
    private $subject = "", $view = null, $text = null;

    public static function to($address, $name = ""){ //one address, or a list of them. All see each other
        $mail = new self;
        return $mail->add("to", $address, $name);
    }
    public function cc($address, $name = ""){
        return $this->add("cc", $address, $name);
    }
    public function bcc($address, $name = ""){
        return $this->add("bcc", $address, $name);
    }
    public function replyTo($address, $name = ""){
        return $this->add("replyTo", $address, $name);
    }
    public function subject($subject){
        $this->subject = $subject;
        return $this;
    }
    public function view($name, $data = []){
        /**
         * @param string $name a file of the mails folder, without .php. It is put in mails/layout.php when there is one
         * @param array  $data the variables of the file, by name
         */
        if (!preg_match('~^[\w-]+(/[\w-]+)*$~D', $name) || !is_file(self::folder()."/{$name}.php")){
            throw new InvalidArgumentException("There is no message '{$name}' in the folder ".self::folder());
        }
        $this->view = [$name, $data];
        return $this;
    }
    public function text($text){ //the whole message, or beside view() what is shown where HTML is not
        $this->text = $text;
        return $this;
    }
    public function attach($file, $name = ""){
        if (!is_file($file)) throw new InvalidArgumentException("There is no file {$file} to attach");
        $this->files[] = [$file, $name];
        return $this;
    }
    public function send(){
        /**
         * @return bool false when it could not be sent, with the reason in the log. True means that the mail server took it
         */
        try {
            $this->deliver();
            return true;
        } catch (\PHPMailer\PHPMailer\Exception $problem) {
            error_log("A mail could not be sent: ".self::oneLine($problem->getMessage()));
            return false;
        }
    }
    public function deliver(){ //the same, but a problem is thrown. Returns the file when it was written to one
        global $config;
        if (!class_exists(PHPMailer::class)) throw new RuntimeException('Mail needs PHPMailer, run: composer require "phpmailer/phpmailer:^6.10 || ^7.0"');
        if ($this->view === null && $this->text === null) throw new InvalidArgumentException("The mail has no view() and no text()");

        $mailer = new PHPMailer(true);
        $mailer->CharSet = "UTF-8";
        $mailer->XMailer = " "; //says nothing about the software
        $host   = (string) getAppEnv("MAIL_HOST");
        $toFile = getenv("ZLIGHT_TESTING") || ($host === "" && getAppEnv("ENVIRONMENT") != "production"); //a test never sends
        $from   = (string) getAppEnv("MAIL_FROM");
        foreach (["MAIL_HOST" => $host, "MAIL_FROM" => $from] as $key => $value) {
            if (!$toFile && $value === "") throw new \PHPMailer\PHPMailer\Exception("{$key} is not set in .env");
        }
        $mailer->setFrom($from === "" && $toFile ? "site@example.com" : $from, (string) getAppEnv("MAIL_FROM_NAME"));

        $mailer->Hostname = substr(strrchr($mailer->From, "@"), 1); //in the message's id, in place of the name of this machine

        foreach (["to" => "addAddress", "cc" => "addCC", "bcc" => "addBCC", "replyTo" => "addReplyTo"] as $list => $method) {
            foreach ($this->$list as [$address, $name]) $mailer->$method($address, $name);
        }
        $mailer->Subject = $this->subject;
        if ($this->view !== null){
            $mailer->isHTML(true);
            $mailer->Body    = $this->html();
            $mailer->AltBody = $this->text ?? self::plain($mailer->Body);
        }else{
            $mailer->Body = $this->text;
        }
        foreach ($this->files as [$file, $name]) $mailer->addAttachment($file, $name);

        if ($toFile) return $this->write($mailer, $config->mailLogDir ?? $config->appRootDir."/logs/mail");
        $this->connect($mailer, $host);
        $mailer->send();
    }
    private function connect($mailer, $host){
        $security = strtolower((string) getAppEnv("MAIL_SECURITY"));
        $port     = (int) getAppEnv("MAIL_PORT") ?: ($security == "ssl" ? 465 : 587);
        if ($security === "") $security = $port == 465 ? "ssl" : "tls";
        if (!in_array($security, ["tls", "ssl", "none"], true)) throw new \PHPMailer\PHPMailer\Exception("MAIL_SECURITY in .env is tls, ssl or none");

        $mailer->isSMTP();
        $mailer->Host        = $host;
        $mailer->Port        = $port;
        $mailer->Timeout     = 15; //seconds. The visitor may be waiting
        $mailer->getSMTPInstance()->Timelimit = 15; //for a server that takes the connection and then says nothing
        $mailer->SMTPSecure  = $security == "none" ? "" : $security;
        $mailer->SMTPAutoTLS = false; //with tls it is asked for, and sending fails without it
        $mailer->SMTPAuth    = (string) getAppEnv("MAIL_USER") !== "";
        $mailer->Username    = (string) getAppEnv("MAIL_USER");
        $mailer->Password    = (string) getAppEnv("MAIL_PASSWORD");
    }
    private function write($mailer, $dir){
        $mailer->preSend(); //makes the message and checks the addresses, as sending does
        if (!is_dir($dir)) @mkdir($dir, 0770, true);
        $now     = sprintf("%.6F", microtime(true));
        $file    = $dir."/".date("Y-m-d_His", (int) $now)."_".substr($now, -6)."_".bin2hex(random_bytes(3));
        $written = @file_put_contents($file.".eml", $mailer->getSentMIMEMessage());
        if ($written === false) throw new \PHPMailer\PHPMailer\Exception("The message could not be written in {$dir}");
        if (!getenv("ZLIGHT_TESTING")) return $file.".eml";
        $sent = ["to" => array_column($this->to, 0), "cc" => array_column($this->cc, 0), "bcc" => array_column($this->bcc, 0), "subject" => $this->subject,
                 "html" => $this->view === null ? null : $mailer->Body, "text" => $this->view === null ? $this->text : $mailer->AltBody, "files" => array_map(fn($file) => $file[1] ?: basename($file[0]), $this->files)];
        file_put_contents($file.".json", json_encode($sent, JSON_INVALID_UTF8_SUBSTITUTE));
        return $file.".eml";
    }
    private function add($list, $address, $name){
        foreach ((array) $address as $one) $this->$list[] = [$one, $name];
        return $this;
    }
    public static function oneLine($message){ //it can hold what a visitor typed, which must not start a line of its own in the log
        return trim(preg_replace('~[\x00-\x1f\x7f]+~', " ", strip_tags($message)));
    }
    private static function folder(){
        global $config;
        return $config->mailsDir ?? $config->appRootDir."/mails";
    }
    private function html(){
        [$name, $data] = $this->view;
        $html   = self::render(self::folder()."/{$name}.php", $data);
        $layout = self::folder()."/layout.php";
        return is_file($layout) ? self::render($layout, ["content" => $html, "subject" => $this->subject] + $data) : $html;
    }
    private static function render($file, $data){
        $level = ob_get_level();
        ob_start();
        try {
            (static function($__file, $__data){
                extract($__data, EXTR_SKIP);
                include($__file);
            })($file, $data);
            return ob_get_contents();
        } finally {
            while (ob_get_level() > $level) ob_end_clean(); //also what the message itself left open
        }
    }
    private static function plain($html){ //links keep their address
        $text = preg_replace(['~<(head|style|script|title)\b.*?</\1>~is', '~\s+~'], ["", " "], $html) ?? $html; //null when a part is too long for it
        $text = preg_replace_callback('~<a\b[^>]*?\shref="([^"]*)"[^>]*>(.*?)</a>~is', fn($link) => trim(strip_tags($link[2])) == $link[1] ? $link[1] : "{$link[2]} ({$link[1]})", $text) ?? $text;
        $text = preg_replace('~<br\s*/?>|</(p|div|h[1-6]|li|tr|table)>~i', "\n", $text);
        $text = html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, "UTF-8");
        return trim(preg_replace(['~[ \t]*\n[ \t]*~', '~\n{3,}~'], ["\n", "\n\n"], $text));
    }
}
?>
<?php
// Agora RTC Token Builder — no composer needed

class AgoraToken {

    const ROLE_PUBLISHER  = 1;
    const ROLE_SUBSCRIBER = 2;

    public static function buildTokenWithUid(
        string $appId,
        string $appCertificate,
        string $channelName,
        int    $uid,
        int    $role,
        int    $expireTimestamp
    ): string {
        $message  = self::buildMessage($appId, $channelName, $uid, $role, $expireTimestamp);
        $sign     = self::generateSignature($appCertificate, $message);
        return base64_encode($message . $sign);
    }

    private static function buildMessage(
        string $appId,
        string $channelName,
        int    $uid,
        int    $role,
        int    $expireTimestamp
    ): string {
        $salt      = random_int(1, 99999999);
        $ts        = time();
        $uidStr    = $uid === 0 ? '' : (string)$uid;

        $msg  = '';
        $msg .= pack('n', 1);                      // version
        $msg .= pack('n', strlen($appId)) . $appId;
        $msg .= pack('n', strlen($channelName)) . $channelName;
        $msg .= pack('n', strlen($uidStr)) . $uidStr;
        $msg .= pack('N', $ts);
        $msg .= pack('N', $salt);
        $msg .= pack('N', $expireTimestamp);
        $msg .= pack('N', $role);

        return $msg;
    }

    private static function generateSignature(string $cert, string $message): string {
        return hash_hmac('sha256', $message, $cert, true);
    }
}

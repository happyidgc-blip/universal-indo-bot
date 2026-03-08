<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('log_errors', 1);
ini_set('error_log', 'error.log');

date_default_timezone_set('Asia/Kolkata');

require_once 'config.php';
require_once 'database.php';

$update = json_decode(file_get_contents("php://input"), true);
if (!$update) exit;

$message = $update['message'] ?? [];
$callback = $update['callback_query'] ?? [];
$chatId = $message['chat']['id'] ?? $callback['message']['chat']['id'] ?? '';
$text = $message['text'] ?? $callback['data'] ?? '';
$userId = $message['from']['id'] ?? $callback['from']['id'] ?? '';

$users = loadData("users.json");
$accounts = loadData("accounts.json");
$codes = loadData("codes.json");
$userState = loadData("userState.json");

foreach (['indo','fresh','prepaid','old','igcc'] as $type) {
    if (!isset($accounts[$type])) $accounts[$type] = [];
}

if (!isset($users[$userId])) {
    $users[$userId] = [
        'balance' => 0,
        'joined' => date('d-m-Y')
    ];
    saveData("users.json", $users);
}

if (!isset($userState[$userId])) {
    $userState[$userId] = ['step' => 'main', 'data' => []];
}

$adminIds = array_filter([$adminId1, $adminId2, $adminId3]);
$adminUsernames = array_filter([$adminUsername1, $adminUsername2, $adminUsername3]);

$currentAdminUsername = "";
$adminUsernamesList = array_values($adminUsernames);
foreach ($adminIds as $index => $id) {
    if ($userId == $id) {
        $currentAdminUsername = $adminUsernamesList[$index] ?? "";
        break;
    }
}
$adminUsernameDisplay = str_replace("_", "\\_", $currentAdminUsername);

if (in_array($userId, $adminIds) && strpos($text, '/') === 0) {
    
    if (strpos($text, '/broadcast') === 0) {
        $messageToSend = trim(str_replace('/broadcast', '', $text));
        if (!empty($messageToSend)) {
            $sent = 0;
            $failed = 0;
            foreach ($users as $id => $user) {
                $result = sendBroadcast($id, $messageToSend);
                if ($result) $sent++; else $failed++;
                usleep(50000);
            }
            sendMessage($chatId, "✅ Broadcast sent!\n📨 Sent: $sent\n❌ Failed: $failed");
        } else {
            sendMessage($chatId, "⚠️ Usage: /broadcast your message here");
        }
    }
    
    if (strpos($text, '/announce') === 0) {
        $messageToSend = trim(str_replace('/announce', '', $text));
        if (!empty($messageToSend)) {
            $sent = 0;
            $failed = 0;
            foreach ($users as $id => $user) {
                $result = sendAnnouncement($id, $messageToSend);
                if ($result) $sent++; else $failed++;
                usleep(50000);
            }
            sendMessage($chatId, "✅ Announcement sent!\n📨 Sent: $sent\n❌ Failed: $failed");
        } else {
            sendMessage($chatId, "⚠️ Usage: /announce Your message here");
        }
    }
    
    $accountTypes = [
        'indo' => ['cmd' => '/add_indo', 'name' => '🇮🇳 INDO IG'],
        'fresh' => ['cmd' => '/add_fresh', 'name' => '✨ FRESH IG'],
        'prepaid' => ['cmd' => '/add_prepaid', 'name' => '🛒 PREPAID IG'],
        'old' => ['cmd' => '/add_old', 'name' => '📀 OLD IG'],
        'igcc' => ['cmd' => '/add_igcc', 'name' => '🔥 IG+CC']
    ];
    
    foreach ($accountTypes as $type => $info) {
        if (strpos($text, $info['cmd']) === 0) {
            $parts = explode(' ', $text);
            array_shift($parts);
            $emails = [];
            $usernames = [];
            foreach ($parts as $part) {
                if (strpos($part, '@') !== false) {
                    $emails[] = $part;
                } else {
                    $usernames[] = $part;
                }
            }
            if (empty($emails) || empty($usernames)) {
                sendMessage($chatId, "⚠️ Usage: {$info['cmd']} user1 user2 user3 user4 user5 email1 email2 ...");
                break;
            }
            $added = 0;
            for ($i = 0; $i < count($emails); $i++) {
                $currentEmail = $emails[$i];
                $start = $i * 5;
                $end = min($start + 5, count($usernames));
                for ($j = $start; $j < $end; $j++) {
                    if (isset($usernames[$j])) {
                        $accounts[$type][] = [
                            'user' => trim($usernames[$j]),
                            'email' => $currentEmail
                        ];
                        $added++;
                    }
                }
            }
            saveData("accounts.json", $accounts);
            sendMessage($chatId, "✅ Added $added {$info['name']} accounts");
            break;
        }
    }
    
    if (strpos($text, '/add') === 0 && !strpos($text, '/add_')) {
        $parts = explode(' ', $text);
        if (count($parts) == 3) {
            $targetId = trim($parts[1]);
            $amount = trim($parts[2]);
            if (isset($users[$targetId])) {
                $users[$targetId]['balance'] += $amount;
                saveData("users.json", $users);
                sendMessage($chatId, "✅ Added ₹$amount to $targetId\n💰 New Balance: ₹{$users[$targetId]['balance']}");
            } else {
                sendMessage($chatId, "❌ User ID not found!");
            }
        }
    }
    
    if ($text == '/users') {
        $msg = "👥 Total Users: " . count($users) . "\n\n";
        foreach ($users as $id => $u) {
            $msg .= "🆔 $id\n💰 ₹{$u['balance']}\n📅 {$u['joined']}\n──────────\n";
        }
        sendMessage($chatId, $msg);
    }
    
    // GENERATE CODE - /code and /generate both supported
    if (strpos($text, '/code') === 0 || strpos($text, '/generate') === 0) {
        $parts = explode(' ', $text);
        if (count($parts) == 3) {
            $codeName = strtoupper(trim($parts[1]));
            $amount = trim($parts[2]);
            
            // Amount numeric check
            if (!is_numeric($amount)) {
                sendMessage($chatId, "❌ Amount must be a number!");
                return;
            }
            
            $codes[$codeName] = [
                'amount' => $amount,
                'used' => false,
                'created' => date('d-m-Y')
            ];
            saveData("codes.json", $codes);
            
            sendMessage($chatId, "✅ Code Generated: $codeName (₹$amount)");
        } else {
            sendMessage($chatId, "⚠️ Usage: /code NAME AMOUNT or /generate NAME AMOUNT");
        }
    }
    
    if ($text == '/stock') {
        $msg = "📦 Stock Available:\n\n";
        $msg .= "🇮🇳 INDO: " . count($accounts['indo'] ?? []) . "\n";
        $msg .= "✨ FRESH: " . count($accounts['fresh'] ?? []) . "\n";
        $msg .= "🛒 PREPAID: " . count($accounts['prepaid'] ?? []) . "\n";
        $msg .= "📀 OLD: " . count($accounts['old'] ?? []) . "\n";
        $msg .= "🔥 IGCC: " . count($accounts['igcc'] ?? []);
        sendMessage($chatId, $msg);
    }
}

if ($callback) {
    $userState[$userId] = ['step' => 'main', 'data' => []];
    saveData("userState.json", $userState);
    exit;
}

if ($text == '/start') {
    $userState[$userId] = ['step' => 'main', 'data' => []];
    saveData("userState.json", $userState);
    showMainMenu($chatId);
    exit;
}

switch ($text) {
    case 'ADD FUNDS':
    case '💰 ADD FUNDS':
        sendMessage($chatId, "⏳ Please wait.. Generating QR 📷");
        $qrData = "upi://pay?ver=01&mode=19&pa=lakshaymafia@fam&pn=UniversalIndoBot&cu=INR";
        $qrUrl = "https://api.qrserver.com/v1/create-qr-code/?size=300x300&data=" . urlencode($qrData);
        $caption = "💰 Add Funds\n\nUPI ID: lakshaymafia@fam\n\nPay on this QR and click Check";
        $keyboard = ['inline_keyboard' => [[['text' => '✅ Check ✅', 'url' => 'https://t.me/NotNinja']]]];
        sendPhotoWithKeyboard($chatId, $qrUrl, $caption, $keyboard);
        break;

    case 'BUY INDO IG':
    case '🇮🇳 BUY INDO IG':
        $userState[$userId] = ['step' => 'select_quantity', 'data' => ['type' => 'indo']];
        saveData("userState.json", $userState);
        showQuantityOptions($chatId, 'indo');
        break;
        
    case 'BUY FRESH IG':
    case '✨ BUY FRESH IG':
        $userState[$userId] = ['step' => 'select_quantity', 'data' => ['type' => 'fresh']];
        saveData("userState.json", $userState);
        showQuantityOptions($chatId, 'fresh');
        break;
        
    case 'BUY PREPAID':
    case '🛒 BUY PREPAID':
        $userState[$userId] = ['step' => 'select_quantity', 'data' => ['type' => 'prepaid']];
        saveData("userState.json", $userState);
        showQuantityOptions($chatId, 'prepaid');
        break;
        
    case 'BUY OLD IG':
    case '📀 BUY OLD IG':
        $userState[$userId] = ['step' => 'select_quantity', 'data' => ['type' => 'old']];
        saveData("userState.json", $userState);
        showQuantityOptions($chatId, 'old');
        break;
        
    case 'BUY IG+CC':
    case '🔥 BUY IG+CC':
        $userState[$userId] = ['step' => 'select_quantity', 'data' => ['type' => 'igcc']];
        saveData("userState.json", $userState);
        showQuantityOptions($chatId, 'igcc');
        break;

    case 'MY BALANCE':
    case '👛 MY BALANCE':
        sendMessage($chatId, "💰 Your Balance: ₹{$users[$userId]['balance']}");
        break;

    case 'STOCK':
    case '📦 STOCK':
        $msg = "📦 Stock Available:\n\n";
        $msg .= "🇮🇳 INDO: " . count($accounts['indo'] ?? []) . "\n";
        $msg .= "✨ FRESH: " . count($accounts['fresh'] ?? []) . "\n";
        $msg .= "🛒 PREPAID: " . count($accounts['prepaid'] ?? []) . "\n";
        $msg .= "📀 OLD: " . count($accounts['old'] ?? []) . "\n";
        $msg .= "🔥 IGCC: " . count($accounts['igcc'] ?? []);
        sendMessage($chatId, $msg);
        break;

    case 'CONTACT':
    case '📞 CONTACT':
        sendMessage($chatId, "👑 Owner: @NotNinja\n🛠️ Admin: @ZenoRealWebs");
        break;

    case 'EXIT':
    case '❌ EXIT':
        $userState[$userId] = ['step' => 'main', 'data' => []];
        saveData("userState.json", $userState);
        sendMessage($chatId, "❌ Purchase cancelled.");
        showMainMenu($chatId);
        break;

    default:
        if (preg_match('/^([A-Z]+) (\d+)$/', $text, $matches)) {
            $typeMap = ['INDO'=>'indo','FRESH'=>'fresh','PREPAID'=>'prepaid','OLD'=>'old','IGCC'=>'igcc'];
            $type = $typeMap[$matches[1]] ?? '';
            $qty = (int)$matches[2];
            $step = $userState[$userId]['step'] ?? '';
            $expectedType = $userState[$userId]['data']['type'] ?? '';
            
            if ($type && $qty > 0 && $step == 'select_quantity' && $type == $expectedType) {
                $priceMap = ['indo'=>15,'fresh'=>10,'prepaid'=>60,'old'=>40,'igcc'=>120];
                $price = $priceMap[$type];
                $total = $price * $qty;
                
                if ($users[$userId]['balance'] >= $total) {
                    if (!empty($accounts[$type]) && count($accounts[$type]) >= $qty) {
                        $deliveryTime = date('h:i A');
                        $deliveryDate = date('d-m-Y');
                        $msg = "<pre>";
                        $emailsShown = [];
                        for ($i = 0; $i < $qty; $i++) {
                            $acc = array_shift($accounts[$type]);
                            $msg .= strtoupper($acc['user']) . "\n";
                            if (!in_array($acc['email'], $emailsShown)) {
                                $emailsShown[] = $acc['email'];
                            }
                        }
                        $msg .= "\n" . implode("\n", $emailsShown) . "\n";
                        $msg .= "PASS : 000999888 // DEFAULT\n";
                        $msg .= "</pre>\n\n";
                        $msg .= "⏰ Time : $deliveryTime\n📅 Date : $deliveryDate\n📦 $qty " . strtoupper($type) . " Accounts Delivered\n\nMAIL CLAIM ON / @FAKEMAILBOT !!";
                        
                        $users[$userId]['balance'] -= $total;
                        sendMessage($chatId, $msg);
                        saveData("users.json", $users);
                        saveData("accounts.json", $accounts);
                    } else {
                        sendMessage($chatId, "❌ Not enough stock! Available: " . count($accounts[$type] ?? []) . " accounts");
                    }
                } else {
                    sendMessage($chatId, "❌ Insufficient balance!\n💰 Required: ₹$total\n👛 Your balance: ₹{$users[$userId]['balance']}");
                }
                $userState[$userId] = ['step' => 'main', 'data' => []];
                saveData("userState.json", $userState);
                showMainMenu($chatId);
            }
        } elseif (strpos($text, '/redeem') === 0) {
            $code = trim(str_replace('/redeem', '', $text));
            $code = strtoupper($code);
            if (isset($codes[$code]) && !$codes[$code]['used']) {
                $amount = $codes[$code]['amount'];
                $users[$userId]['balance'] += $amount;
                $codes[$code]['used'] = true;
                $codes[$code]['used_by'] = $userId;
                $codes[$code]['used_on'] = date('d-m-Y');
                saveData("users.json", $users);
                saveData("codes.json", $codes);
                sendMessage($chatId, "✅ Code Redeemed! ₹$amount added.\n\n👛 New Balance: ₹{$users[$userId]['balance']}");
            } else {
                sendMessage($chatId, "❌ Invalid or used code!");
            }
        }
        break;
}

saveData("users.json", $users);
saveData("accounts.json", $accounts);
saveData("codes.json", $codes);
saveData("userState.json", $userState);

function sendBroadcast($chatId, $message) {
    date_default_timezone_set('Asia/Kolkata');
    $time = date('h:i A');
    $date = date('d/m/y');
    $fullMessage = "📢 Broadcast Message:\n\n$message\n\n⏰ $time • $date";
    global $botToken;
    return file_get_contents("https://api.telegram.org/bot$botToken/sendMessage?" . http_build_query([
        'chat_id' => $chatId, 'text' => $fullMessage, 'parse_mode' => 'HTML'
    ]));
}

function sendAnnouncement($chatId, $message) {
    date_default_timezone_set('Asia/Kolkata');
    $time = date('h:i A');
    $date = date('d/m/y');
    $fullMessage = "💥 Announcement 🔥\n\n✨ $message ✨\n\n🗓️ Today: $date 🗓️\n⏰ Time: $time ⏰\n\n✨ Thanks For Being Part Of Universal Indo Bot! ✨\n\n🌊 THIS MESSAGE FOR EVERYONE 🌊";
    global $botToken;
    return file_get_contents("https://api.telegram.org/bot$botToken/sendMessage?" . http_build_query([
        'chat_id' => $chatId, 'text' => $fullMessage, 'parse_mode' => 'HTML'
    ]));
}

function showMainMenu($chatId) {
    global $price;
    $keyboard = [
        'keyboard' => [
            ['ADD FUNDS', 'BUY PREPAID'],
            ['BUY INDO IG', 'BUY FRESH IG'],
            ['MY BALANCE', 'BUY OLD IG'],
            ['BUY IG+CC', 'STOCK'],
            ['CONTACT']
        ],
        'resize_keyboard' => true
    ];
    $msg = "🤍 TOP QUALITY INDO 🤍\n\n🔥 WELCOME TO UNIVERSAL INDO BOT ‼️\n\n☎️ ANY PROBLEM? CONTACT : @NotNinja ☎️\n\n❤️‍🔥 Join Gc : @HappyBhai9111 ❤️‍🔥\n─────────────────────\n⚡ CHOOSE BUTTONS DOWN ⚡\n─────────────────────";
    sendKeyboard($chatId, $msg, $keyboard);
}

function showQuantityOptions($chatId, $type) {
    $priceMap = ['indo'=>15,'fresh'=>10,'prepaid'=>60,'old'=>40,'igcc'=>120];
    $price = $priceMap[$type];
    $display = strtoupper($type == 'igcc' ? 'IGCC' : $type);
    $keyboard = [
        'keyboard' => [[$display." 5", $display." 10", $display." 15", $display." 20"]],
        'resize_keyboard' => true
    ];
    $keyboard['keyboard'][] = ['❌ EXIT'];
    $msg = "╔══════════════════╗\n     Buy $display\n╚══════════════════╝\n\n💲 Price Per $display: ₹$price\n💲 How Many Do You Want To Buy? (Min 5)";
    sendKeyboard($chatId, $msg, $keyboard);
}

function sendMessage($chatId, $text) {
    global $botToken;
    return file_get_contents("https://api.telegram.org/bot$botToken/sendMessage?" . http_build_query([
        'chat_id' => $chatId, 'text' => $text, 'parse_mode' => 'HTML'
    ]));
}

function sendKeyboard($chatId, $text, $keyboard) {
    global $botToken;
    file_get_contents("https://api.telegram.org/bot$botToken/sendMessage?" . http_build_query([
        'chat_id' => $chatId, 'text' => $text, 'reply_markup' => json_encode($keyboard), 'parse_mode' => 'HTML'
    ]));
}

function sendPhotoWithKeyboard($chatId, $photoUrl, $caption, $keyboard) {
    global $botToken;
    file_get_contents("https://api.telegram.org/bot$botToken/sendPhoto?" . http_build_query([
        'chat_id' => $chatId, 'photo' => $photoUrl, 'caption' => $caption, 'reply_markup' => json_encode($keyboard), 'parse_mode' => 'HTML'
    ]));
}
?>
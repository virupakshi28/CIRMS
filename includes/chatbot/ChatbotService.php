<?php
/**
 * Cyber Security Assistant - Core service
 * Validates cybersecurity-only questions and generates responses.
 */

class ChatbotService
{
    public const REJECTION_MESSAGE = 'Sorry, I can answer only cybersecurity-related questions.';
    public const MAX_MESSAGE_LENGTH = 500;
    public const MAX_HISTORY = 50;
    public const RATE_LIMIT_SECONDS = 1;

    /** Broad cybersecurity keyword dictionary for intent detection */
    private const CYBER_KEYWORDS = [
        'cyber', 'cybersecurity', 'cyber security', 'information security', 'infosec',
        'security', 'secure', 'hack', 'hacker', 'hacking', 'attack', 'attacker',
        'malware', 'virus', 'trojan', 'worm', 'spyware', 'adware', 'keylogger', 'rootkit',
        'phishing', 'phish', 'spear', 'spoof', 'spoofing', 'ransomware', 'ransom',
        'ddos', 'dos', 'denial', 'breach', 'leak', 'exfiltration', 'vulnerability', 'cve',
        'exploit', 'payload', 'backdoor', 'botnet', 'c2', 'command and control',
        'firewall', 'ids', 'ips', 'siem', 'soc', 'incident', 'response', 'ir ', 'forensic',
        'forensics', 'pentest', 'penetration', 'vapt', 'assessment', 'threat', 'risk',
        'malicious', 'intrusion', 'unauthorized', 'authentication', 'authorization',
        'mfa', '2fa', 'multi-factor', 'otp', 'password', 'credential', 'encryption',
        'decrypt', 'encrypt', 'hash', 'ssl', 'tls', 'https', 'certificate', 'pki',
        'network', 'subnet', 'vlan', 'router', 'switch', 'packet', 'tcp', 'udp', 'dns',
        'ip address', 'port scan', 'nmap', 'wireshark', 'snort', 'suricata',
        'sql injection', 'sqli', 'xss', 'csrf', 'owasp', 'injection', 'buffer overflow',
        'zero day', '0day', 'patch', 'hardening', 'baseline', 'compliance', 'gdpr',
        'hipaa', 'pci', 'iso 27001', 'nist', 'cis', 'audit', 'log', 'monitoring',
        'endpoint', 'edr', 'xdr', 'antivirus', 'defender', 'sandbox', 'ioc', 'indicator',
        'apt', 'advanced persistent', 'social engineering', 'pretexting', 'baiting',
        'insider', 'supply chain', 'zero trust', 'segmentation', 'dmz', 'proxy', 'vpn',
        'cloud security', 'aws security', 'azure security', 'container', 'kubernetes',
        'devsecops', 'secure coding', 'sast', 'dast', 'appsec', 'web application',
        'data protection', 'privacy', 'pii', 'classification', 'dlp', 'backup',
        'disaster recovery', 'business continuity', 'ransom note', 'decryptor',
        'cyber law', 'cybercrime', 'cfaa', 'regulation', 'awareness', 'training',
        'security policy', 'access control', 'rbac', 'least privilege', 'iam',
        'active directory', 'ldap', 'kerberos', 'brute force', 'dictionary attack',
        'mitre', 'att&ck', 'kill chain', 'diamond model', 'threat hunting',
        'vulnerability scan', 'nessus', 'qualys', 'openvas', 'burp', 'metasploit',
        'kali', 'security tool', 'splunk', 'qradar', 'elastic', 'log analysis',
        'blockchain security', 'iot security', 'scada', 'ics', 'ot security',
        'report incident', 'handle incident', 'containment', 'eradication', 'recovery',
    ];

    /** Predefined Q&A knowledge base (topic key => patterns + response HTML) */
    private const KNOWLEDGE_BASE = [
        'cybersecurity' => [
            'patterns' => [
                'what is cyber security', 'what is cybersecurity', 'what is cyber',
                'cyber security mean', 'cybersecurity mean', 'meaning of cyber security',
                'meaning of cybersecurity', 'define cyber security', 'define cybersecurity',
                'explain cyber security', 'explain cybersecurity', 'cyber security definition',
                'cybersecurity definition', 'what does cyber security mean',
                'what does cybersecurity mean', 'cyber security', 'cybersecurity',
                'information security',
            ],
            'response' => '<strong>Cybersecurity</strong> (also called <em>cyber security</em> or <em>information security</em>) is the practice of protecting computers, networks, systems, applications, and data from digital attacks, unauthorized access, damage, and theft.<br><br><strong>Key goals (CIA triad):</strong><br>• <strong>Confidentiality</strong> — only authorized users can access data<br>• <strong>Integrity</strong> — data is accurate and unaltered<br>• <strong>Availability</strong> — systems and data are accessible when needed<br><br><strong>Common areas:</strong> network security, endpoint protection, identity & access management, incident response, risk management, security awareness, and compliance.<br><br><strong>Why it matters:</strong> organizations face threats like phishing, malware, ransomware, and data breaches — strong cybersecurity reduces risk and supports business continuity.',
        ],
        'phishing' => [
            'patterns' => ['phishing', 'phish', 'fake email', 'spear phishing', 'email scam'],
            'response' => '<strong>Phishing</strong> is a social engineering attack where attackers impersonate trusted entities via email, SMS, or fake websites to steal credentials or deploy malware.<br><br><strong>Signs:</strong> urgent language, mismatched sender domains, suspicious links, requests for passwords.<br><br><strong>Defense:</strong> enable MFA, use email filtering, verify senders, report suspicious messages to your security team.',
        ],
        'ransomware' => [
            'patterns' => ['ransomware', 'ransom', 'encrypted files', 'lockbit', 'wannacry', 'crypto locker'],
            'response' => '<strong>Ransomware</strong> encrypts files and demands payment for decryption. Notable strains include WannaCry, REvil, and LockBit.<br><br><strong>Response:</strong> do not pay ransom without legal/IR guidance; isolate infected systems; identify strain; notify security team; restore from offline backups.<br><br><strong>Prevention:</strong> offline backups (3-2-1 rule), patching, application whitelisting, user training.',
        ],
        'malware' => [
            'patterns' => ['malware', 'virus', 'trojan', 'worm', 'spyware', 'keylogger'],
            'response' => '<strong>Malware</strong> is malicious software designed to disrupt, damage, or gain unauthorized access.<br><br><strong>Types:</strong> viruses (attach to programs), trojans (disguised apps), worms (self-spread), spyware, keyloggers.<br><br><strong>Response:</strong> isolate host, run EDR/antivirus scan, remove malware, patch entry point, restore from clean backup if needed.',
        ],
        'ddos' => [
            'patterns' => ['ddos', 'dos attack', 'denial of service', 'traffic flood'],
            'response' => '<strong>DDoS</strong> floods targets with traffic to cause outage. Types include volumetric (UDP/ICMP), protocol (SYN flood), and application-layer (HTTP flood).<br><br><strong>Handling:</strong> contact ISP/hosting provider, enable rate limiting, use CDN/scrubbing (Cloudflare, AWS Shield), activate IR plan, document traffic for forensics.',
        ],
        'sql_injection' => [
            'patterns' => ['sql injection', 'sqli', 'sql inject'],
            'response' => '<strong>SQL Injection</strong> inserts malicious SQL into application queries, potentially exposing or modifying database data.<br><br><strong>Prevention:</strong> parameterized queries/prepared statements, input validation, least-privilege DB accounts, WAF rules, regular code review and penetration testing.',
        ],
        'xss' => [
            'patterns' => ['xss', 'cross-site scripting', 'cross site scripting'],
            'response' => '<strong>XSS (Cross-Site Scripting)</strong> injects malicious scripts into web pages viewed by other users.<br><br><strong>Types:</strong> stored, reflected, DOM-based.<br><br><strong>Prevention:</strong> output encoding, Content Security Policy (CSP), input sanitization, HttpOnly cookies, framework auto-escaping.',
        ],
        'firewall' => [
            'patterns' => ['firewall', 'packet filter', 'stateful firewall', 'next-gen firewall', 'ngfw'],
            'response' => '<strong>Firewall</strong> controls network traffic based on security rules. Types: packet-filtering, stateful inspection, application-layer, and next-generation firewalls (NGFW) with IPS/AV integration.<br><br><strong>Best practice:</strong> default-deny policy, log denied traffic, segment networks, review rules regularly.',
        ],
        'incident_response' => [
            'patterns' => ['incident response', 'ir plan', 'handle incident', 'report incident', 'security incident'],
            'response' => '<strong>Incident Response</strong> follows phases: Preparation → Detection & Analysis → Containment → Eradication → Recovery → Lessons Learned (NIST SP 800-61).<br><br><strong>Immediate steps:</strong> classify severity, preserve evidence, contain spread, notify stakeholders, document timeline, restore services safely.',
        ],
        'mfa' => [
            'patterns' => ['mfa', '2fa', 'two factor', 'multi factor', 'authenticator'],
            'response' => '<strong>MFA</strong> requires two or more factors: something you know (password), have (token/app), or are (biometric).<br><br><strong>Best practice:</strong> prefer authenticator apps or hardware keys over SMS; enforce MFA on email, VPN, and admin consoles.',
        ],
        'siem' => [
            'patterns' => ['siem', 'security information', 'log management', 'splunk', 'qradar'],
            'response' => '<strong>SIEM</strong> (Security Information and Event Management) aggregates logs from systems, correlates events, and supports detection, investigation, and compliance reporting.<br><br><strong>Use cases:</strong> alert on failed logins, detect lateral movement, centralize audit trails, support SOC investigations.',
        ],
        'soc' => [
            'patterns' => ['soc', 'security operations center', 'security operations'],
            'response' => '<strong>SOC</strong> monitors, detects, analyzes, and responds to cybersecurity events 24/7. Functions include alert triage, threat hunting, incident coordination, and metrics reporting (MTTD, MTTR).',
        ],
        'encryption' => [
            'patterns' => ['encryption', 'encrypt', 'decrypt', 'aes', 'rsa', 'cryptography'],
            'response' => '<strong>Encryption</strong> protects confidentiality using algorithms (AES for symmetric, RSA/ECC for asymmetric). Use TLS 1.2+ in transit, encrypt sensitive data at rest, manage keys via KMS/HSM, and never store passwords in plaintext.',
        ],
        'penetration_testing' => [
            'patterns' => ['penetration test', 'pentest', 'pen test', 'ethical hack'],
            'response' => '<strong>Penetration Testing</strong> simulates real attacks to find exploitable weaknesses before adversaries do. Types: black-box, grey-box, white-box. Always require scope, rules of engagement, and written authorization.',
        ],
        'vulnerability' => [
            'patterns' => ['vulnerability', 'cve', 'patch management', 'vulnerability assessment'],
            'response' => '<strong>Vulnerability Management</strong> identifies, prioritizes, and remediates security flaws. Use CVSS for severity, scan regularly, patch critical issues quickly, and track exceptions with compensating controls.',
        ],
        'forensics' => [
            'patterns' => ['forensic', 'forensics', 'digital forensics', 'evidence', 'chain of custody'],
            'response' => '<strong>Digital Forensics</strong> preserves and analyzes digital evidence. Principles: maintain chain of custody, work on forensic images, document tools and hashes, minimize alteration of original media.',
        ],
        'firewall_basics' => [
            'patterns' => ['what is firewall'],
            'response' => '<strong>Firewall</strong> is a network security device that monitors and filters incoming/outgoing traffic based on configured security rules.',
        ],
    ];

    /**
     * Determine if a user question is cybersecurity-related.
     */
    public static function isCybersecurityQuestion(string $message): bool
    {
        $normalized = self::normalize($message);
        if (strlen($normalized) < 2) {
            return false;
        }

        // Compound phrases (e.g. "what is cyber security mean")
        if (self::containsCyberPhrase($normalized)) {
            return true;
        }

        // "What is / define / explain / meaning" + security context
        if (preg_match('/\b(what is|whats|what s|define|explain|meaning of|mean|tell me about)\b/u', $normalized)
            && preg_match('/\b(cyber|security|cybersecurity|infosec|threat|attack|malware|phishing|ransomware|firewall|encryption|hacking)\b/u', $normalized)) {
            return true;
        }

        foreach (self::CYBER_KEYWORDS as $keyword) {
            if (str_contains($normalized, self::normalize($keyword))) {
                return true;
            }
        }

        // Short questions like "what is X" — check knowledge patterns
        foreach (self::KNOWLEDGE_BASE as $entry) {
            foreach ($entry['patterns'] as $pattern) {
                if (str_contains($normalized, self::normalize($pattern))) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Generate a response for a validated cybersecurity question.
     */
    public static function generateResponse(string $message): string
    {
        $normalized = self::normalize($message);

        // Priority: general cybersecurity definition questions
        if (self::isCybersecurityDefinitionQuestion($normalized)) {
            return self::KNOWLEDGE_BASE['cybersecurity']['response'];
        }

        // Match predefined knowledge base (longest / most specific first)
        $bestMatch = null;
        $bestLen = 0;
        foreach (self::KNOWLEDGE_BASE as $entry) {
            foreach ($entry['patterns'] as $pattern) {
                $p = self::normalize($pattern);
                if (str_contains($normalized, $p) && strlen($p) > $bestLen) {
                    $bestLen = strlen($p);
                    $bestMatch = $entry['response'];
                }
            }
        }
        if ($bestMatch !== null) {
            return $bestMatch;
        }

        // Generic cybersecurity guidance by detected theme
        if (preg_match('/\b(how|steps|procedure|process)\b/', $normalized)) {
            return 'For security procedures: <strong>1)</strong> Identify and classify the issue, <strong>2)</strong> Contain impact, <strong>3)</strong> Eradicate root cause, <strong>4)</strong> Recover systems, <strong>5)</strong> Document lessons learned. Align with your organization\'s Incident Response plan and report via the CIRMS portal when applicable.';
        }

        if (preg_match('/\b(tool|software|platform)\b/', $normalized)) {
            return 'Security tooling depends on your environment. Common categories: <strong>SIEM</strong> (Splunk, QRadar), <strong>EDR</strong> (CrowdStrike, Defender), <strong>vulnerability scanners</strong> (Nessus, Qualys), <strong>firewalls/NGFW</strong>, and <strong>ticketing/IR platforms</strong> like CIRMS. Evaluate based on asset coverage, integration, and SOC workflow.';
        }

        return 'I can help with cybersecurity topics including threats (phishing, malware, ransomware), defenses (firewall, MFA, encryption), operations (SIEM, SOC, incident response), and best practices. Please ask a more specific security question—for example: <em>What is phishing?</em> or <em>How do I handle a ransomware incident?</em>';
    }

    /**
     * Sanitize user input before storage/processing.
     */
    public static function sanitizeMessage(string $message): string
    {
        $message = trim($message);
        $message = strip_tags($message);
        $message = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $message) ?? $message;
        if (mb_strlen($message) > self::MAX_MESSAGE_LENGTH) {
            $message = mb_substr($message, 0, self::MAX_MESSAGE_LENGTH);
        }
        return $message;
    }

    /**
     * Rate limit: one request per second per session.
     */
    public static function checkRateLimit(): bool
    {
        $now = time();
        $last = $_SESSION['chatbot_last_request'] ?? 0;
        if ($now - $last < self::RATE_LIMIT_SECONDS) {
            return false;
        }
        $_SESSION['chatbot_last_request'] = $now;

        $minute = (int) floor($now / 60);
        if (($_SESSION['chatbot_rate_minute'] ?? 0) !== $minute) {
            $_SESSION['chatbot_rate_minute'] = $minute;
            $_SESSION['chatbot_rate_count'] = 0;
        }
        $_SESSION['chatbot_rate_count'] = ($_SESSION['chatbot_rate_count'] ?? 0) + 1;
        return $_SESSION['chatbot_rate_count'] <= 30;
    }

    public static function saveHistory(int $userId, string $role, string $message, string $response): void
    {
        $stmt = db()->prepare(
            'INSERT INTO chat_history (user_id, user_role, message, response) VALUES (?, ?, ?, ?)'
        );
        $stmt->execute([$userId, $role, $message, $response]);
    }

    /**
     * @return array<int, array{id:int,message:string,response:string,created_at:string}>
     */
    public static function getHistory(int $userId, int $limit = 30): array
    {
        $limit = min($limit, self::MAX_HISTORY);
        $stmt = db()->prepare(
            'SELECT id, message, response, created_at FROM chat_history
             WHERE user_id = ? ORDER BY created_at ASC LIMIT ?'
        );
        $stmt->bindValue(1, $userId, PDO::PARAM_INT);
        $stmt->bindValue(2, $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public static function clearHistory(int $userId): void
    {
        $stmt = db()->prepare('DELETE FROM chat_history WHERE user_id = ?');
        $stmt->execute([$userId]);
    }

    /** Guest session history (landing page visitors, not logged in) */
    public static function saveGuestHistory(string $message, string $response): void
    {
        if (!isset($_SESSION['chatbot_guest_history'])) {
            $_SESSION['chatbot_guest_history'] = [];
        }
        $_SESSION['chatbot_guest_history'][] = [
            'message'  => $message,
            'response' => $response,
            'time'     => date('H:i'),
        ];
        if (count($_SESSION['chatbot_guest_history']) > self::MAX_HISTORY) {
            $_SESSION['chatbot_guest_history'] = array_slice($_SESSION['chatbot_guest_history'], -self::MAX_HISTORY);
        }
    }

    /**
     * @return array<int, array{message:string,response:string,time:string}>
     */
    public static function getGuestHistory(): array
    {
        return $_SESSION['chatbot_guest_history'] ?? [];
    }

    public static function clearGuestHistory(): void
    {
        unset($_SESSION['chatbot_guest_history']);
    }

    private static function normalize(string $text): string
    {
        $text = mb_strtolower($text, 'UTF-8');
        $text = str_replace(['cyber-security', 'cybersecurity'], ['cyber security', 'cyber security'], $text);
        $text = preg_replace('/[^\p{L}\p{N}\s\-]/u', ' ', $text) ?? $text;
        return preg_replace('/\s+/', ' ', trim($text)) ?? trim($text);
    }

    private static function containsCyberPhrase(string $normalized): bool
    {
        $phrases = [
            'cyber security', 'cybersecurity', 'information security', 'network security',
            'computer security', 'it security', 'digital security', 'online security',
        ];
        foreach ($phrases as $phrase) {
            if (str_contains($normalized, $phrase)) {
                return true;
            }
        }
        return str_contains($normalized, 'cyber') && str_contains($normalized, 'security');
    }

    private static function isCybersecurityDefinitionQuestion(string $normalized): bool
    {
        if (!self::containsCyberPhrase($normalized)) {
            return false;
        }
        return (bool) preg_match(
            '/\b(what is|whats|what s|define|explain|meaning|mean|tell me about|describe)\b/u',
            $normalized
        );
    }
}

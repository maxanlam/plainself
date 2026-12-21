<?php

use dokuwiki\Extension\ActionPlugin;
use dokuwiki\Extension\Event;
use dokuwiki\Extension\EventHandler;
use dokuwiki\Ip;

class action_plugin_plainselfratelimit extends ActionPlugin
{
    private const MAX_ATTEMPTS = 10;
    private const WINDOW_SECONDS = 900;

    public function register(EventHandler $controller)
    {
        $controller->register_hook('AUTH_LOGIN_CHECK', 'BEFORE', $this, 'checkRateLimit', null, 100);
        $controller->register_hook('AUTH_LOGIN_CHECK', 'AFTER', $this, 'recordLoginResult', null, 100);
    }

    public function checkRateLimit(Event $event, $param)
    {
        if (!$this->hasCredentials($event->data)) return;

        $key = $this->getClientKey();
        $blocked = $this->withState(function (&$state, $now) use ($key) {
            return isset($state[$key]) && $state[$key]['blocked_until'] > $now;
        });

        if (!$blocked) return;

        $event->data['plainself_rate_limited'] = true;
        $event->result = false;
        $event->preventDefault();
        http_status(429, 'Too many login attempts');

        if (empty($event->data['silent'])) {
            msg($this->getLang('rate_limited'), -1);
        }
    }

    public function recordLoginResult(Event $event, $param)
    {
        if (
            !$this->hasCredentials($event->data) ||
            !empty($event->data['plainself_rate_limited']) ||
            !is_bool($event->result)
        ) {
            return;
        }

        $key = $this->getClientKey();
        $success = $event->result;

        $this->withState(function (&$state, $now) use ($key, $success) {
            if ($success) {
                unset($state[$key]);
                return;
            }

            $record = $state[$key] ?? [
                'attempts' => 0,
                'window_started' => $now,
                'blocked_until' => 0,
            ];

            if ($record['window_started'] + self::WINDOW_SECONDS <= $now) {
                $record = [
                    'attempts' => 0,
                    'window_started' => $now,
                    'blocked_until' => 0,
                ];
            }

            $record['attempts']++;
            if ($record['attempts'] >= self::MAX_ATTEMPTS) {
                $record['blocked_until'] = $now + self::WINDOW_SECONDS;
            }

            $state[$key] = $record;
        });
    }

    private function hasCredentials($data)
    {
        return is_array($data) &&
            isset($data['user'], $data['password']) &&
            is_string($data['user']) &&
            is_string($data['password']) &&
            $data['user'] !== '' &&
            $data['password'] !== '';
    }

    private function getClientKey()
    {
        return hash('sha256', Ip::clientIp());
    }

    private function withState(callable $callback)
    {
        $stateFile = DOKU_INC . 'data/meta/plainself_login_rate_limit.json';
        $lockFile = $stateFile . '.lock';

        if (!io_mkdir_p(dirname($stateFile))) {
            throw new RuntimeException('Could not create the login rate-limit state directory.');
        }

        $lock = fopen($lockFile, 'c');
        if ($lock === false) {
            throw new RuntimeException('Could not open the login rate-limit lock file.');
        }

        try {
            if (!flock($lock, LOCK_EX)) {
                throw new RuntimeException('Could not lock the login rate-limit state.');
            }

            $state = [];
            if (is_file($stateFile)) {
                $contents = file_get_contents($stateFile);
                if ($contents === false) {
                    throw new RuntimeException('Could not read the login rate-limit state.');
                }

                if ($contents !== '') {
                    $state = json_decode($contents, true, 512, JSON_THROW_ON_ERROR);
                    if (!is_array($state)) {
                        throw new RuntimeException('The login rate-limit state is invalid.');
                    }
                }
            }

            $now = time();
            foreach ($state as $key => $record) {
                if (
                    !is_string($key) ||
                    !preg_match('/^[a-f0-9]{64}$/', $key) ||
                    !is_array($record) ||
                    !isset($record['attempts'], $record['window_started'], $record['blocked_until']) ||
                    !is_int($record['attempts']) ||
                    !is_int($record['window_started']) ||
                    !is_int($record['blocked_until'])
                ) {
                    throw new RuntimeException('The login rate-limit state is invalid.');
                }

                if (
                    $record['window_started'] + self::WINDOW_SECONDS <= $now &&
                    $record['blocked_until'] <= $now
                ) {
                    unset($state[$key]);
                }
            }

            $result = $callback($state, $now);
            $encoded = json_encode($state, JSON_THROW_ON_ERROR);
            if (!io_saveFile($stateFile, $encoded)) {
                throw new RuntimeException('Could not save the login rate-limit state.');
            }

            return $result;
        } finally {
            flock($lock, LOCK_UN);
            fclose($lock);
        }
    }
}

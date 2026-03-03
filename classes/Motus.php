<?php

class Motus
{
    private string $secret;
    private int $maxTries = 6;

    public function __construct(string $secret)
    {
        $this->secret = strtolower($secret);
    }

    public function getSecret(): string
    {
        return $this->secret;
    }

    public function getFirstLetter(): string
    {
        return strtoupper($this->secret[0]);
    }

    public function getMaxTries(): int
    {
        return $this->maxTries;
    }

    // B = bien placé (vert), P = présent (jaune), _ = absent (gris)
    public function checkGuess(string $guess): array
    {
        $guess = strtolower(trim($guess));
        $secret = $this->secret;

        $len = strlen($secret);
        $result = array_fill(0, $len, '_');

        // 1) Bien placées
        $secretPool = str_split($secret);
        for ($i = 0; $i < $len; $i++) {
            if (isset($guess[$i]) && $guess[$i] === $secret[$i]) {
                $result[$i] = 'B';
                $secretPool[$i] = null;
            }
        }

        // 2) Présentes mais mal placées
        for ($i = 0; $i < $len; $i++) {
            if ($result[$i] === 'B') continue;

            $ch = $guess[$i] ?? '';
            if ($ch === '') continue;

            $pos = array_search($ch, $secretPool, true);
            if ($pos !== false) {
                $result[$i] = 'P';
                $secretPool[$pos] = null;
            }
        }

        return $result;
    }

    public function isWin(string $guess): bool
    {
        return strtolower(trim($guess)) === $this->secret;
    }
}
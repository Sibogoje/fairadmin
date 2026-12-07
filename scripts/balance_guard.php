<?php
/**
 * No transactions on empty or overdrawn accounts.
 *
 * A member whose current balance is zero or below gets no debits (regular
 * payments, adhoc payments, transaction fees, admin and monthly fees,
 * termination fees, debit reversals) and no interest share. Money coming in
 * (capital additions, credit reversals) is still allowed, so the account can
 * be brought back above zero.
 *
 * "Current balance" is the NewBalance of the member's latest ledger row, as
 * the `balances` view and `member_fees.balance` report it.
 */

if (!function_exists('balance_guard_has_funds')) {
    /** True when the balance is above zero (to the cent). */
    function balance_guard_has_funds($balance): bool
    {
        return is_numeric($balance) && round((float)$balance, 2) > 0;
    }
}

if (!function_exists('balance_guard_current')) {
    /** The member's current balance, or null if the member has no ledger rows. */
    function balance_guard_current(mysqli $conn, string $memberId): ?float
    {
        $st = $conn->prepare("SELECT `NewBalance` FROM `balances` WHERE `memberID` = ?");
        $st->bind_param('s', $memberId);
        $st->execute();
        $row = $st->get_result()->fetch_assoc();
        $st->close();
        return $row === null ? null : (float)$row['NewBalance'];
    }
}

if (!function_exists('balance_guard_message')) {
    /** Explanation shown when a transaction is refused for this reason. */
    function balance_guard_message(string $what, string $memberId, $balance): string
    {
        return $what . ' for member ' . $memberId . ' was not posted: the account balance is R'
            . number_format((float)$balance, 2, '.', ',')
            . '. No transactions are allowed on accounts with a balance of zero or less.';
    }
}

<?php
// Retired: an old monthly fee script that no page uses. It had no login check
// and no protection against double charging. Monthly fees are posted by
// mprocess.php from Transactions/monthlyfees.php.
http_response_code(410);
echo json_encode(['statusCode' => 201, 'datas' => 'This action has been retired. Please use Monthly Fees.', 'error' => 'This action has been retired. Please use Monthly Fees.']);

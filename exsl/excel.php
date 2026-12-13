<?php
require_once __DIR__ . '/../security.php';
dashboard_require_admin();
$sql = "SELECT *
FROM transaction";

$result = mysqli_query($connection, $sql);
$output ='<table>
<tr>
<th>id</th>
                                                        <th>client id</th>
                                                        <th>terminal id</th>
                                                        <th>tran date time</th>
                                                        <th>date</th>
                                                        <th>time</th>
                                                        <th>tran amount</th>
                                                        <th>tran fee</th>
                                                        <th>reference number</th>
                                                        <th>response status</th>
                                                        <th>service name</th>
                                                        <th>user</th>
                                                        <th>system trace audit number</th>
                                                        <th>p_an</th>
                                                        <th>mobile no</th>
                                                        <th>exp date</th>
                                                        <th>tran currency code</th>
                                                        <th>additional amount</th>
                                                        <th>payee id</th>
                                                        <th>personal payment info</th>
                                                        <th>to card</th>
                                                        <th>to account</th>
                                                        <th>cash back amount</th>
                                                        <th>response code</th>
                                                        <th>additional data</th>
                                                        <th>payees count</th>
                                                        <th>working key</th>
                                                        <th>service id</th>
                                                        <th>phone number</th>
                                                        <th>phone</th>
                                                        <th>approval code</th>
</tr>';
while ($excel = mysqli_fetch_assoc($result)) 
{
    $output.='<tr>
    <th align = "center">'.htmlspecialchars((string) $excel['id'], ENT_QUOTES, 'UTF-8').'</th>
    <th align = "center">'.htmlspecialchars((string) $excel['client_id'], ENT_QUOTES, 'UTF-8').'</th>
    <th align = "center">'.htmlspecialchars((string) $excel['terminal_id'], ENT_QUOTES, 'UTF-8').'</th>
    <th align = "center">'.htmlspecialchars((string) $excel['tran_date_time'], ENT_QUOTES, 'UTF-8').'</th>
    <th align = "center">'.htmlspecialchars((string) $excel['date'], ENT_QUOTES, 'UTF-8').'</th>
    <th align = "center">'.htmlspecialchars((string) $excel['time'], ENT_QUOTES, 'UTF-8').'</th>
    <th align = "center">'.htmlspecialchars((string) $excel['tran_amount'], ENT_QUOTES, 'UTF-8').'</th>
    <th align = "center">'.htmlspecialchars((string) $excel['tran_fee'], ENT_QUOTES, 'UTF-8').'</th>
    <th align = "center">'.htmlspecialchars((string) $excel['reference_number'], ENT_QUOTES, 'UTF-8').'</th>
    <th align = "center">'.htmlspecialchars((string) $excel['response_status'], ENT_QUOTES, 'UTF-8').'</th>
    <th align = "center">'.htmlspecialchars((string) $excel['service_name'], ENT_QUOTES, 'UTF-8').'</th>
    <th align = "center">'.htmlspecialchars((string) $excel['user'], ENT_QUOTES, 'UTF-8').'</th>
    <th align = "center">'.htmlspecialchars((string) $excel['system_trace_audit_number'], ENT_QUOTES, 'UTF-8').'</th>
    <th align = "center">'.htmlspecialchars((string) $excel['p_an'], ENT_QUOTES, 'UTF-8').'</th>
    <th align = "center">'.htmlspecialchars((string) $excel['mobile_no'], ENT_QUOTES, 'UTF-8').'</th>
    <th align = "center">'.htmlspecialchars((string) $excel['exp_date'], ENT_QUOTES, 'UTF-8').'</th>
    <th align = "center">'.htmlspecialchars((string) $excel['tran_currency_code'], ENT_QUOTES, 'UTF-8').'</th>
    <th align = "center">'.htmlspecialchars((string) $excel['additional_amount'], ENT_QUOTES, 'UTF-8').'</th>
    <th align = "center">'.htmlspecialchars((string) $excel['payee_id'], ENT_QUOTES, 'UTF-8').'</th>
    <th align = "center">'.htmlspecialchars((string) $excel['personal_payment_info'], ENT_QUOTES, 'UTF-8').'</th>
    <th align = "center">'.htmlspecialchars((string) $excel['to_card'], ENT_QUOTES, 'UTF-8').'</th>
    <th align = "center">'.htmlspecialchars((string) $excel['to_account'], ENT_QUOTES, 'UTF-8').'</th>
    <th align = "center">'.htmlspecialchars((string) $excel['cash_back_amount'], ENT_QUOTES, 'UTF-8').'</th>
    <th align = "center">'.htmlspecialchars((string) $excel['response_code'], ENT_QUOTES, 'UTF-8').'</th>
    <th align = "center">'.htmlspecialchars((string) $excel['additional_data'], ENT_QUOTES, 'UTF-8').'</th>
    <th align = "center">'.htmlspecialchars((string) $excel['payees_count'], ENT_QUOTES, 'UTF-8').'</th>
    <th align = "center">'.htmlspecialchars((string) $excel['working_key'], ENT_QUOTES, 'UTF-8').'</th>
    <th align = "center">'.htmlspecialchars((string) $excel['service_id'], ENT_QUOTES, 'UTF-8').'</th>
    <th align = "center">'.htmlspecialchars((string) $excel['phone_number'], ENT_QUOTES, 'UTF-8').'</th>
    <th align = "center">'.htmlspecialchars((string) $excel['phone'], ENT_QUOTES, 'UTF-8').'</th>
    <th align = "center">'.htmlspecialchars((string) $excel['approval_code'], ENT_QUOTES, 'UTF-8').'</th>
    </tr>';
}
$output.='</table>';
header('Content-Type:aplication/xls');
header('Content-Disposition:attachment;filename=excel.xls');
echo $output;
?>
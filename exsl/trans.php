<?php
require_once __DIR__ . '/../security.php';
dashboard_require_admin();
$sql = "SELECT service_name,COUNT(service_name) as countid,SUM(tran_amount) as sumamount,SUM(tran_fee) as sumfee
FROM transaction                                                    
GROUP BY service_name";

$result = mysqli_query($connection, $sql);
$output ='<table>
<tr>
<th>Trans Type</th>
                                                        <th>Total Trans Count</th>
                                                        <th>Total Amount</th>
                                                        <th>Total Fees</th>
</tr>';
while ($excel = mysqli_fetch_assoc($result)) 
{
    $output.='<tr>
    <th align = "center">'.htmlspecialchars((string) $excel['service_name'], ENT_QUOTES, 'UTF-8').'</th>
                                                                <th align = "center">'.htmlspecialchars((string) $excel['countid'], ENT_QUOTES, 'UTF-8').'</th>
                                                                <th align = "center">'.htmlspecialchars((string) $excel['sumamount'], ENT_QUOTES, 'UTF-8').'</th>
                                                                <th align = "center">'.htmlspecialchars((string) $excel['sumfee'], ENT_QUOTES, 'UTF-8').'</th>
    
    </tr>';
}
$output.='</table>';
header('Content-Type:aplication/xls');
header('Content-Disposition:attachment;filename=excel.xls');
echo $output;
?>
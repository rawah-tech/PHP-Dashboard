<?php
require_once __DIR__ . '/../security.php';
dashboard_require_admin();
$sql = "SELECT *
FROM terminal";

$result = mysqli_query($connection, $sql);
$output ='<table>
<tr>
<th>id</th>
<th>terminal_id</th>
<th>active/inactive</th>
<th>merchant_id</th>
<th>merchant_name</th>
<th>market_name</th>
<th>phone_no</th>
<th>s_im_serial_no</th>
<th>p_os_serial_no</th>
<th>bank_branch</th>
<th>accountnumber</th>
<th>location</th>
<th>user</th>
</tr>';
while ($excel = mysqli_fetch_assoc($result)) 
{
    $output.='<tr>
  
    
                                                                    <th align = "center">'.htmlspecialchars((string) $excel['id'], ENT_QUOTES, 'UTF-8').'</th>
                                                               <th align = "center">'.htmlspecialchars((string) $excel['terminal_id'], ENT_QUOTES, 'UTF-8').'</th>
                                                                <th align = "center">'.htmlspecialchars((string) $excel['active'], ENT_QUOTES, 'UTF-8').'</th>
                                                                    <th align = "center">'.htmlspecialchars((string) $excel['merchant_id'], ENT_QUOTES, 'UTF-8').'</th>
                                                                    <th align = "center">'.htmlspecialchars((string) $excel['merchant_name'], ENT_QUOTES, 'UTF-8').'</th>
                                                                    <th align = "center">'.htmlspecialchars((string) $excel['market_name'], ENT_QUOTES, 'UTF-8').'</th>
                                                                    <th align = "center">'.htmlspecialchars((string) $excel['phone_no'], ENT_QUOTES, 'UTF-8').'</th>
                                                                    <th align = "center">'.htmlspecialchars((string) $excel['s_im_serial_no'], ENT_QUOTES, 'UTF-8').'</th>
                                                                    <th align = "center">'.htmlspecialchars((string) $excel['p_os_serial_no'], ENT_QUOTES, 'UTF-8').'</th>
                                                                    <th align = "center">'.htmlspecialchars((string) $excel['bank_branch'], ENT_QUOTES, 'UTF-8').'</th>
                                                                    <th align = "center">'.htmlspecialchars((string) $excel['accountnumber'], ENT_QUOTES, 'UTF-8').'</th>
                                                                    <th align = "center">'.htmlspecialchars((string) $excel['location'], ENT_QUOTES, 'UTF-8').'</th>
                                                                    <th align = "center">'.htmlspecialchars((string) $excel['user'], ENT_QUOTES, 'UTF-8').'</th>
    </tr>';
}
$output.='</table>';
header('Content-Type:aplication/xls');
header('Content-Disposition:attachment;filename=excel.xls');
echo $output;
?>
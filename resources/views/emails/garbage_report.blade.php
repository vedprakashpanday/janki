<!DOCTYPE html>
<html>
<body style="font-family: Arial, sans-serif; line-height: 1.6; color: #333;">
    <h2 style="color: #1A365D;">Garbage Collection Execution Report</h2>
    <p>The automated garbage collection job has successfully run for today. Below are the details of the permanently deleted soft-deleted records:</p>
    
    <table border="1" cellpadding="10" cellspacing="0" style="border-collapse: collapse; width: 100%; max-width: 600px;">
        <thead style="background-color: #f4f4f4;">
            <tr>
                <th style="text-align: left;">Table Name</th>
                <th style="text-align: center;">Records Permanently Deleted</th>
            </tr>
        </thead>
        <tbody>
            @foreach($reportData as $row)
            <tr>
                <td>{{ $row['table'] }}</td>
                <td style="text-align: center; font-weight: bold; color: #d9534f;">{{ $row['deleted_count'] }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>
    
    <p style="margin-top: 20px; font-size: 12px; color: #777;">This is an automated system email from JankiVilla ERP.</p>
</body>
</html>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>New Ticket Created - Admin Notification - {{ config('app.name') }}</title>
    <style>
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
            line-height: 1.6;
            color: #333;
            max-width: 600px;
            margin: 0 auto;
            padding: 20px;
        }
        .header {
            background-color: #343a40;
            color: white;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            text-align: center;
        }
        .ticket-info {
            background-color: #e7f3ff;
            padding: 15px;
            border-radius: 6px;
            margin: 20px 0;
            border-left: 4px solid #007bff;
        }
        .system-info {
            background-color: #f8f9fa;
            padding: 15px;
            border-radius: 6px;
            margin: 20px 0;
        }
        .customer-info {
            background-color: #f5f5f5;
            padding: 15px;
            border-radius: 6px;
            margin: 20px 0;
        }
        .button {
            display: inline-block;
            background-color: #007bff;
            color: white;
            padding: 12px 24px;
            text-decoration: none;
            border-radius: 6px;
            margin: 20px 0;
        }
        .admin-button {
            background-color: #6c757d;
            margin-left: 10px;
        }
        .urgent {
            background-color: #f8d7da;
            border-left-color: #dc3545;
            color: #721c24;
        }
        .status-badge {
            display: inline-block;
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 12px;
            font-weight: bold;
            text-transform: uppercase;
        }
        .status-open { background-color: #d4edda; color: #155724; }
        .priority-high { color: #dc3545; font-weight: bold; }
        .priority-medium { color: #fd7e14; }
        .priority-low { color: #28a745; }
        .footer {
            margin-top: 30px;
            padding-top: 20px;
            border-top: 1px solid #eee;
            font-size: 14px;
            color: #666;
        }
        .stats {
            display: flex;
            justify-content: space-between;
            margin: 15px 0;
        }
        .stat-item {
            text-align: center;
            flex: 1;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>{{ config('app.name') }} - Admin Notification</h1>
        <p>New Support Ticket Created</p>
    </div>

    <p>Hello Administrator,</p>

    <p>A new support ticket has been created in the system. As an administrator, you are receiving this notification for monitoring and oversight purposes.</p>

    <div class="ticket-info {{ $ticket->priority === 'high' ? 'urgent' : '' }}">
        <h3>Ticket Summary</h3>
        <p><strong>Ticket ID:</strong> #{{ $ticket->id }}</p>
        <p><strong>Subject:</strong> {{ $ticket->subject }}</p>
        <p><strong>Status:</strong> <span class="status-badge status-{{ strtolower($ticket->status) }}">{{ ucfirst($ticket->status) }}</span></p>
        <p><strong>Priority:</strong> <span class="priority-{{ strtolower($ticket->priority) }}">{{ ucfirst($ticket->priority) }}</span></p>
        <p><strong>Department:</strong> {{ $ticket->department->name ?? 'General Support' }}</p>
        <p><strong>Created:</strong> {{ $ticket->created_at->format('F j, Y \a\t g:i A') }}</p>
        <p><strong>Assignment Status:</strong> 
            @if($ticket->assignedTo)
                Assigned to {{ $ticket->assignedTo->name }}
            @else
                <span style="color: #dc3545;">Unassigned - Requires Attention</span>
            @endif
        </p>
    </div>

    <div class="customer-info">
        <h4>Customer Details</h4>
        <p><strong>Name:</strong> {{ $ticket->customer_name }}</p>
        <p><strong>Email:</strong> {{ $ticket->customer_email }}</p>
        @if($ticket->customer_phone)
            <p><strong>Phone:</strong> {{ $ticket->customer_phone }}</p>
        @endif
        @if($ticket->customer)
            <p><strong>Customer Type:</strong> {{ $ticket->customer->helpdesk_role ?? 'Customer' }}</p>
            @if($ticket->customer->company)
                <p><strong>Company:</strong> {{ $ticket->customer->company }}</p>
            @endif
        @endif
    </div>

    <div class="system-info">
        <h4>System Information</h4>
        <p><strong>Source:</strong> {{ $ticket->source ?? 'Web Portal' }}</p>
        <p><strong>IP Address:</strong> {{ $ticket->created_ip ?? 'Not recorded' }}</p>
        <p><strong>User Agent:</strong> {{ $ticket->user_agent ?? 'Not recorded' }}</p>
        @if($ticket->attachments && $ticket->attachments->count() > 0)
            <p><strong>Attachments:</strong> {{ $ticket->attachments->count() }} file(s)</p>
        @endif
    </div>

    <div style="text-align: center;">
        <a href="{{ $ticketUrl }}" class="button">View Ticket</a>
        <a href="{{ route('helpdesk.admin.index') }}" class="button admin-button">Admin Dashboard</a>
    </div>

    @if($ticket->priority === 'high' || !$ticket->assignedTo)
        <div style="background-color: #fff3cd; color: #856404; padding: 15px; border-radius: 6px; margin: 20px 0; border-left: 4px solid #ffc107;">
            <h4 style="margin-top: 0;">⚠️ Admin Action Required</h4>
            @if($ticket->priority === 'high')
                <p>• This is a <strong>high priority</strong> ticket that requires immediate attention.</p>
            @endif
            @if(!$ticket->assignedTo)
                <p>• This ticket is currently <strong>unassigned</strong> and needs to be assigned to an agent.</p>
            @endif
            <p>Please review and take appropriate action to ensure SLA compliance.</p>
        </div>
    @endif

    <div class="system-info">
        <h4>Department Performance (Last 30 Days)</h4>
        <div class="stats">
            <div class="stat-item">
                <strong>Open Tickets</strong><br>
                <span style="font-size: 18px; color: #007bff;">{{ $ticket->department->open_tickets_count ?? 'N/A' }}</span>
            </div>
            <div class="stat-item">
                <strong>Avg Response</strong><br>
                <span style="font-size: 18px; color: #28a745;">{{ $ticket->department->avg_response_time ?? 'N/A' }}</span>
            </div>
            <div class="stat-item">
                <strong>Resolution Rate</strong><br>
                <span style="font-size: 18px; color: #17a2b8;">{{ $ticket->department->resolution_rate ?? 'N/A' }}%</span>
            </div>
        </div>
    </div>

    <h4>Administrative Actions Available:</h4>
    <ul>
        <li>Assign ticket to specific agent or department</li>
        <li>Escalate priority if necessary</li>
        <li>Monitor response times and SLA compliance</li>
        <li>Review department performance metrics</li>
        <li>Generate reports for management</li>
    </ul>

    <div class="footer">
        <p><strong>System Configuration:</strong></p>
        <ul>
            <li>Department SLA: {{ $ticket->department->response_time ?? '24 hours' }} response / {{ $ticket->department->resolution_time ?? '72 hours' }} resolution</li>
            <li>Auto-assignment: {{ $ticket->department->auto_assign ? 'Enabled' : 'Disabled' }}</li>
            <li>Escalation rules: {{ $ticket->department->escalation_enabled ? 'Active' : 'Inactive' }}</li>
        </ul>

        <hr style="margin: 20px 0;">
        <p style="font-size: 12px; color: #999;">
            This is an automated administrative notification from the {{ config('app.name') }} helpdesk system.
            <br>
            For system configuration or technical issues, please contact your system administrator.
            <br>
            © {{ date('Y') }} {{ config('app.name') }}. All rights reserved.
        </p>
    </div>
</body>
</html>
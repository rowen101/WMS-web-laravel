<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Ticket Updated - {{ config('app.name') }}</title>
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
            background-color: #28a745;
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
        .changes {
            background-color: #fff3cd;
            padding: 15px;
            border-radius: 6px;
            margin: 20px 0;
            border-left: 4px solid #ffc107;
        }
        .customer-info {
            background-color: #f5f5f5;
            padding: 15px;
            border-radius: 6px;
            margin: 20px 0;
        }
        .button {
            display: inline-block;
            background-color: #28a745;
            color: white;
            padding: 12px 24px;
            text-decoration: none;
            border-radius: 6px;
            margin: 20px 0;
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
        .status-pending { background-color: #fff3cd; color: #856404; }
        .status-resolved { background-color: #d1ecf1; color: #0c5460; }
        .status-closed { background-color: #f8d7da; color: #721c24; }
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
        .change-item {
            margin: 10px 0;
            padding: 8px;
            background-color: #f8f9fa;
            border-radius: 4px;
        }
        .old-value {
            text-decoration: line-through;
            color: #dc3545;
        }
        .new-value {
            color: #28a745;
            font-weight: bold;
        }
        .sla-warning {
            background-color: #f8d7da;
            color: #721c24;
            padding: 15px;
            border-radius: 6px;
            margin: 20px 0;
            border-left: 4px solid #dc3545;
        }
        .sla-good {
            background-color: #d4edda;
            color: #155724;
            padding: 15px;
            border-radius: 6px;
            margin: 20px 0;
            border-left: 4px solid #28a745;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>{{ config('app.name') }} - Staff Portal</h1>
        <p>Ticket Update Notification</p>
    </div>

    <p>Hello {{ $recipientType === 'manager' ? 'Manager' : 'Agent' }},</p>

    <p>A ticket in your {{ $recipientType === 'manager' ? 'department' : 'queue' }} has been updated. Please review the changes and take appropriate action if needed.</p>

    <div class="ticket-info {{ $ticket->priority === 'high' ? 'urgent' : '' }}">
        <h3>Ticket Details</h3>
        <p><strong>Ticket ID:</strong> #{{ $ticket->id }}</p>
        <p><strong>Subject:</strong> {{ $ticket->subject }}</p>
        <p><strong>Status:</strong> <span class="status-badge status-{{ strtolower($ticket->status) }}">{{ ucfirst($ticket->status) }}</span></p>
        <p><strong>Priority:</strong> <span class="priority-{{ strtolower($ticket->priority) }}">{{ ucfirst($ticket->priority) }}</span></p>
        <p><strong>Department:</strong> {{ $ticket->department->name ?? 'General Support' }}</p>
        <p><strong>Last Updated:</strong> {{ $ticket->updated_at->format('F j, Y \a\t g:i A') }}</p>
        <p><strong>Assigned To:</strong> 
            @if($ticket->assignedTo)
                {{ $ticket->assignedTo->name }}
            @else
                <span style="color: #dc3545;">Unassigned</span>
            @endif
        </p>
    </div>

    <div class="customer-info">
        <h4>Customer Information</h4>
        <p><strong>Name:</strong> {{ $ticket->customer_name }}</p>
        <p><strong>Email:</strong> {{ $ticket->customer_email }}</p>
        @if($ticket->customer_phone)
            <p><strong>Phone:</strong> {{ $ticket->customer_phone }}</p>
        @endif
        @if($ticket->customer && $ticket->customer->company)
            <p><strong>Company:</strong> {{ $ticket->customer->company }}</p>
        @endif
    </div>

    @if(!empty($changes))
        <div class="changes">
            <h4>Changes Made:</h4>
            @foreach($changes as $field => $change)
                <div class="change-item">
                    <strong>{{ ucfirst(str_replace('_', ' ', $field)) }}:</strong>
                    @if(isset($change['old']) && isset($change['new']))
                        <br>
                        <span class="old-value">{{ $change['old'] }}</span> → <span class="new-value">{{ $change['new'] }}</span>
                    @else
                        <span class="new-value">Updated</span>
                    @endif
                </div>
            @endforeach
        </div>
    @endif

    {{-- SLA Status --}}
    @php
        $createdHours = $ticket->created_at->diffInHours(now());
        $responseTime = $ticket->department->response_time ?? 24;
        $resolutionTime = $ticket->department->resolution_time ?? 72;
    @endphp

    @if($ticket->status !== 'closed' && $ticket->status !== 'resolved')
        @if($createdHours > $responseTime && !$ticket->first_response_at)
            <div class="sla-warning">
                <h4 style="margin-top: 0;">⚠️ SLA Alert - Response Time Exceeded</h4>
                <p>This ticket has exceeded the response time SLA ({{ $responseTime }} hours). Immediate attention required.</p>
                <p><strong>Created:</strong> {{ $createdHours }} hours ago</p>
            </div>
        @elseif($createdHours > $resolutionTime)
            <div class="sla-warning">
                <h4 style="margin-top: 0;">🚨 SLA Alert - Resolution Time Exceeded</h4>
                <p>This ticket has exceeded the resolution time SLA ({{ $resolutionTime }} hours). Escalation may be required.</p>
                <p><strong>Created:</strong> {{ $createdHours }} hours ago</p>
            </div>
        @else
            <div class="sla-good">
                <h4 style="margin-top: 0;">✅ SLA Status - On Track</h4>
                <p>This ticket is within SLA guidelines.</p>
                <p><strong>Time remaining for response:</strong> {{ max(0, $responseTime - $createdHours) }} hours</p>
                <p><strong>Time remaining for resolution:</strong> {{ max(0, $resolutionTime - $createdHours) }} hours</p>
            </div>
        @endif
    @endif

    <div style="text-align: center;">
        <a href="{{ $ticketUrl }}" class="button">View & Manage Ticket</a>
    </div>

    @if($ticket->status === 'pending')
        <div style="background-color: #fff3cd; color: #856404; padding: 15px; border-radius: 6px; margin: 20px 0; border-left: 4px solid #ffc107;">
            <h4 style="margin-top: 0;">⏳ Customer Response Required</h4>
            <p>This ticket is waiting for additional information from the customer. Consider following up if no response is received within a reasonable timeframe.</p>
        </div>
    @elseif($ticket->status === 'resolved')
        <div style="background-color: #d1ecf1; color: #0c5460; padding: 15px; border-radius: 6px; margin: 20px 0; border-left: 4px solid #17a2b8;">
            <h4 style="margin-top: 0;">✅ Ticket Resolved</h4>
            <p>This ticket has been marked as resolved. It will be automatically closed if the customer doesn't respond within 3 days.</p>
        </div>
    @elseif(!$ticket->assignedTo)
        <div style="background-color: #f8d7da; color: #721c24; padding: 15px; border-radius: 6px; margin: 20px 0; border-left: 4px solid #dc3545;">
            <h4 style="margin-top: 0;">🚨 Assignment Required</h4>
            <p>This ticket is currently unassigned. Please assign it to an appropriate agent to ensure timely resolution.</p>
        </div>
    @endif

    <h4>Recommended Actions:</h4>
    <ul>
        @if($recipientType === 'manager')
            <li>Review the changes and ensure they align with department policies</li>
            <li>Monitor SLA compliance and escalate if necessary</li>
            <li>Assign or reassign the ticket if needed</li>
            <li>Provide guidance to agents if required</li>
        @else
            <li>Review the ticket details and any new information</li>
            <li>Respond to the customer if action is required</li>
            <li>Update the ticket status as work progresses</li>
            <li>Escalate to management if needed</li>
        @endif
    </ul>

    <div class="footer">
        <p><strong>Department Information:</strong></p>
        <p>
            Department: {{ $ticket->department->name ?? 'General Support' }}<br>
            Response SLA: {{ $ticket->department->response_time ?? '24' }} hours<br>
            Resolution SLA: {{ $ticket->department->resolution_time ?? '72' }} hours
        </p>

        <hr style="margin: 20px 0;">
        <p style="font-size: 12px; color: #999;">
            This is an automated notification from the {{ config('app.name') }} helpdesk system.
            <br>
            You are receiving this because you are {{ $recipientType === 'manager' ? 'a manager of' : 'assigned to' }} this ticket or department.
            <br>
            © {{ date('Y') }} {{ config('app.name') }}. All rights reserved.
        </p>
    </div>
</body>
</html>
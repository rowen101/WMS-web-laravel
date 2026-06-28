<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Customer Reply - {{ config('app.name') }}</title>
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
        .reply-content {
            background-color: #f8f9fa;
            padding: 20px;
            border-radius: 6px;
            margin: 20px 0;
            border-left: 4px solid #17a2b8;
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
        .reply-author {
            background-color: #e9ecef;
            padding: 10px;
            border-radius: 4px;
            margin: 10px 0;
            font-size: 14px;
        }
        .attachments {
            background-color: #fff3cd;
            padding: 10px;
            border-radius: 4px;
            margin: 10px 0;
        }
        .attachment-item {
            display: inline-block;
            background-color: #007bff;
            color: white;
            padding: 4px 8px;
            border-radius: 4px;
            margin: 2px;
            font-size: 12px;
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
        <p>Customer Reply Notification</p>
    </div>

    <p>Hello {{ $recipientType === 'manager' ? 'Manager' : 'Agent' }},</p>

    <p>A customer has replied to a ticket in your {{ $recipientType === 'manager' ? 'department' : 'queue' }}. Please review and respond promptly.</p>

    <div class="ticket-info {{ $ticket->priority === 'high' ? 'urgent' : '' }}">
        <h3>Ticket Details</h3>
        <p><strong>Ticket ID:</strong> #{{ $ticket->id }}</p>
        <p><strong>Subject:</strong> {{ $ticket->subject }}</p>
        <p><strong>Status:</strong> <span class="status-badge status-{{ strtolower($ticket->status) }}">{{ ucfirst($ticket->status) }}</span></p>
        <p><strong>Priority:</strong> <span class="priority-{{ strtolower($ticket->priority) }}">{{ ucfirst($ticket->priority) }}</span></p>
        <p><strong>Department:</strong> {{ $ticket->department->name ?? 'General Support' }}</p>
        <p><strong>Reply Date:</strong> {{ $reply->created_at->format('F j, Y \a\t g:i A') }}</p>
        <p><strong>Assigned To:</strong> 
            @if($ticket->assignedTo)
                {{ $ticket->assignedTo->name }}
            @else
                <span style="color: #dc3545;">Unassigned - Requires Assignment</span>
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
        @if($ticket->customer)
            <p><strong>Customer Type:</strong> {{ $ticket->customer->helpdesk_role ?? 'Customer' }}</p>
        @endif
    </div>

    <div class="reply-author">
        <strong>Reply from:</strong> {{ $replyAuthor->name ?? $ticket->customer_name }}
        @if($replyAuthor && $replyAuthor->helpdesk_role)
            ({{ ucfirst($replyAuthor->helpdesk_role) }})
        @else
            (Customer)
        @endif
        <br>
        <strong>Reply Time:</strong> {{ $reply->created_at->format('F j, Y \a\t g:i A') }}
    </div>

    <div class="reply-content">
        <h4>Customer Message:</h4>
        <div style="white-space: pre-wrap; word-wrap: break-word;">{{ $reply->message }}</div>
        
        @if($reply->attachments && $reply->attachments->count() > 0)
            <div class="attachments">
                <h5>Attachments ({{ $reply->attachments->count() }}):</h5>
                @foreach($reply->attachments as $attachment)
                    <span class="attachment-item">📎 {{ $attachment->original_name }} ({{ number_format($attachment->file_size / 1024, 1) }}KB)</span>
                @endforeach
                <p style="font-size: 12px; margin-top: 10px;">
                    <em>Download attachments from the ticket management interface.</em>
                </p>
            </div>
        @endif
    </div>

    {{-- SLA Status --}}
    @php
        $lastReplyHours = $reply->created_at->diffInHours(now());
        $responseTime = $ticket->department->response_time ?? 24;
        $resolutionTime = $ticket->department->resolution_time ?? 72;
        $ticketAge = $ticket->created_at->diffInHours(now());
    @endphp

    @if($ticket->status !== 'closed' && $ticket->status !== 'resolved')
        @if($lastReplyHours > 4 && $ticket->priority === 'high')
            <div class="sla-warning">
                <h4 style="margin-top: 0;">🚨 Urgent Response Required</h4>
                <p>This is a high priority ticket and the customer replied {{ $lastReplyHours }} hours ago. Immediate response required.</p>
            </div>
        @elseif($lastReplyHours > 12)
            <div class="sla-warning">
                <h4 style="margin-top: 0;">⚠️ Response Overdue</h4>
                <p>Customer replied {{ $lastReplyHours }} hours ago. Response time SLA may be at risk.</p>
            </div>
        @elseif($ticketAge > $resolutionTime)
            <div class="sla-warning">
                <h4 style="margin-top: 0;">🚨 Resolution SLA Exceeded</h4>
                <p>This ticket has exceeded the resolution time SLA ({{ $resolutionTime }} hours). Escalation required.</p>
                <p><strong>Ticket Age:</strong> {{ $ticketAge }} hours</p>
            </div>
        @else
            <div class="sla-good">
                <h4 style="margin-top: 0;">✅ SLA Status - On Track</h4>
                <p>Response received {{ $lastReplyHours }} hours ago. Please respond within SLA guidelines.</p>
                <p><strong>Response SLA:</strong> {{ $responseTime }} hours</p>
            </div>
        @endif
    @endif

    <div style="text-align: center;">
        <a href="{{ $ticketUrl }}" class="button">Respond to Ticket</a>
    </div>

    @if(!$ticket->assignedTo)
        <div style="background-color: #f8d7da; color: #721c24; padding: 15px; border-radius: 6px; margin: 20px 0; border-left: 4px solid #dc3545;">
            <h4 style="margin-top: 0;">🚨 Assignment Required</h4>
            <p>This ticket is currently unassigned. Please assign it to an appropriate agent immediately to ensure timely response.</p>
        </div>
    @elseif($ticket->assignedTo->id !== auth()->id() && $recipientType !== 'manager')
        <div style="background-color: #d1ecf1; color: #0c5460; padding: 15px; border-radius: 6px; margin: 20px 0; border-left: 4px solid #17a2b8;">
            <h4 style="margin-top: 0;">ℹ️ Assignment Notice</h4>
            <p>This ticket is assigned to <strong>{{ $ticket->assignedTo->name }}</strong>. You're receiving this notification as a department member.</p>
        </div>
    @endif

    <h4>Recommended Actions:</h4>
    <ul>
        @if($recipientType === 'manager')
            <li>Ensure the ticket is assigned to an appropriate agent</li>
            <li>Monitor response time to maintain SLA compliance</li>
            <li>Review the customer's message for escalation needs</li>
            <li>Provide guidance to agents if complex issues arise</li>
        @else
            <li>Read the customer's message carefully and understand their needs</li>
            <li>Respond promptly with helpful information or solutions</li>
            <li>Update the ticket status as appropriate (pending, resolved, etc.)</li>
            <li>Escalate to management if the issue is beyond your expertise</li>
        @endif
        @if($reply->attachments && $reply->attachments->count() > 0)
            <li>Review all attachments provided by the customer</li>
        @endif
    </ul>

    <div style="background-color: #e7f3ff; padding: 15px; border-radius: 6px; margin: 20px 0; border-left: 4px solid #007bff;">
        <h4 style="margin-top: 0;">💡 Response Tips</h4>
        <ul style="margin-bottom: 0;">
            <li>Acknowledge the customer's message and thank them for the additional information</li>
            <li>Address each point or question raised by the customer</li>
            <li>Provide clear, step-by-step instructions when applicable</li>
            <li>Set expectations for next steps or timeline</li>
            <li>Ask clarifying questions if more information is needed</li>
        </ul>
    </div>

    <div class="footer">
        <p><strong>Department Information:</strong></p>
        <p>
            Department: {{ $ticket->department->name ?? 'General Support' }}<br>
            Response SLA: {{ $ticket->department->response_time ?? '24' }} hours<br>
            Resolution SLA: {{ $ticket->department->resolution_time ?? '72' }} hours<br>
            Auto-assignment: {{ $ticket->department->auto_assign ? 'Enabled' : 'Disabled' }}
        </p>

        <p><strong>Ticket History:</strong></p>
        <p>
            Created: {{ $ticket->created_at->format('M j, Y g:i A') }}<br>
            Last Updated: {{ $ticket->updated_at->format('M j, Y g:i A') }}<br>
            Total Replies: {{ $ticket->replies->count() ?? 0 }}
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
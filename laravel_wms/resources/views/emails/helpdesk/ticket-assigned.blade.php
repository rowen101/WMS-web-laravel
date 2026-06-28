<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Ticket Assigned - {{ config('app.name') }}</title>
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
            background-color: #6f42c1;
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
        .assignment-info {
            background-color: #f3e5f5;
            padding: 15px;
            border-radius: 6px;
            margin: 20px 0;
            border-left: 4px solid #6f42c1;
        }
        .customer-info {
            background-color: #f5f5f5;
            padding: 15px;
            border-radius: 6px;
            margin: 20px 0;
        }
        .button {
            display: inline-block;
            background-color: #6f42c1;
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
        .sla-info {
            background-color: #d4edda;
            color: #155724;
            padding: 15px;
            border-radius: 6px;
            margin: 20px 0;
            border-left: 4px solid #28a745;
        }
        .sla-warning {
            background-color: #f8d7da;
            color: #721c24;
            padding: 15px;
            border-radius: 6px;
            margin: 20px 0;
            border-left: 4px solid #dc3545;
        }
        .original-message {
            background-color: #f8f9fa;
            padding: 15px;
            border-radius: 6px;
            margin: 20px 0;
            border-left: 4px solid #6c757d;
            max-height: 200px;
            overflow-y: auto;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>{{ config('app.name') }} - Staff Portal</h1>
        <p>Ticket Assignment Notification</p>
    </div>

    <p>Hello {{ $assignedTo->name }},</p>

    <p>A support ticket has been assigned to you. Please review the details below and take appropriate action.</p>

    <div class="ticket-info {{ $ticket->priority === 'high' ? 'urgent' : '' }}">
        <h3>Ticket Details</h3>
        <p><strong>Ticket ID:</strong> #{{ $ticket->id }}</p>
        <p><strong>Subject:</strong> {{ $ticket->subject }}</p>
        <p><strong>Status:</strong> <span class="status-badge status-{{ strtolower($ticket->status) }}">{{ ucfirst($ticket->status) }}</span></p>
        <p><strong>Priority:</strong> <span class="priority-{{ strtolower($ticket->priority) }}">{{ ucfirst($ticket->priority) }}</span></p>
        <p><strong>Department:</strong> {{ $ticket->department->name ?? 'General Support' }}</p>
        <p><strong>Created:</strong> {{ $ticket->created_at->format('F j, Y \a\t g:i A') }}</p>
        <p><strong>Age:</strong> {{ $ticket->created_at->diffForHumans() }}</p>
    </div>

    <div class="assignment-info">
        <h4>Assignment Information</h4>
        <p><strong>Assigned To:</strong> {{ $assignedTo->name }} ({{ $assignedTo->email }})</p>
        <p><strong>Assigned By:</strong> {{ $assignedBy->name ?? 'System' }}</p>
        <p><strong>Assignment Date:</strong> {{ now()->format('F j, Y \a\t g:i A') }}</p>
        @if($assignedBy && $assignedBy->id !== $assignedTo->id)
            <p><strong>Assignment Reason:</strong> Manual assignment by {{ $assignedBy->helpdesk_role ?? 'manager' }}</p>
        @else
            <p><strong>Assignment Reason:</strong> Auto-assignment based on department rules</p>
        @endif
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
            @if($ticket->customer->created_at)
                <p><strong>Customer Since:</strong> {{ $ticket->customer->created_at->format('F Y') }}</p>
            @endif
        @endif
    </div>

    <div class="original-message">
        <h4>Original Customer Message:</h4>
        <div style="white-space: pre-wrap; word-wrap: break-word;">{{ $ticket->description }}</div>
        
        @if($ticket->attachments && $ticket->attachments->count() > 0)
            <div style="margin-top: 15px; padding-top: 15px; border-top: 1px solid #dee2e6;">
                <h5>Attachments ({{ $ticket->attachments->count() }}):</h5>
                @foreach($ticket->attachments as $attachment)
                    <div style="background-color: #007bff; color: white; padding: 4px 8px; border-radius: 4px; margin: 2px; display: inline-block; font-size: 12px;">
                        📎 {{ $attachment->original_name }} ({{ number_format($attachment->file_size / 1024, 1) }}KB)
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    {{-- SLA Status --}}
    @php
        $ticketAge = $ticket->created_at->diffInHours(now());
        $responseTime = $ticket->department->response_time ?? 24;
        $resolutionTime = $ticket->department->resolution_time ?? 72;
    @endphp

    @if($ticket->status !== 'closed' && $ticket->status !== 'resolved')
        @if($ticketAge > $responseTime && !$ticket->first_response_at)
            <div class="sla-warning">
                <h4 style="margin-top: 0;">🚨 SLA Alert - Response Overdue</h4>
                <p>This ticket has exceeded the response time SLA ({{ $responseTime }} hours). <strong>Immediate response required.</strong></p>
                <p><strong>Ticket Age:</strong> {{ $ticketAge }} hours</p>
                <p><strong>Response Due:</strong> {{ $ticketAge - $responseTime }} hours overdue</p>
            </div>
        @elseif($ticketAge > ($responseTime * 0.75))
            <div class="sla-warning">
                <h4 style="margin-top: 0;">⚠️ SLA Warning - Response Due Soon</h4>
                <p>This ticket is approaching the response time SLA deadline.</p>
                <p><strong>Time Remaining:</strong> {{ max(0, $responseTime - $ticketAge) }} hours to respond</p>
            </div>
        @else
            <div class="sla-info">
                <h4 style="margin-top: 0;">✅ SLA Status - On Track</h4>
                <p>This ticket is within SLA guidelines.</p>
                <p><strong>Response Due:</strong> {{ max(0, $responseTime - $ticketAge) }} hours remaining</p>
                <p><strong>Resolution Due:</strong> {{ max(0, $resolutionTime - $ticketAge) }} hours remaining</p>
            </div>
        @endif
    @endif

    <div style="text-align: center;">
        <a href="{{ $ticketUrl }}" class="button">View & Respond to Ticket</a>
    </div>

    @if($ticket->priority === 'high')
        <div style="background-color: #f8d7da; color: #721c24; padding: 15px; border-radius: 6px; margin: 20px 0; border-left: 4px solid #dc3545;">
            <h4 style="margin-top: 0;">🚨 High Priority Ticket</h4>
            <p>This is a high priority ticket that requires immediate attention. Please respond as soon as possible.</p>
            <ul style="margin-bottom: 0;">
                <li>Review the customer's issue carefully</li>
                <li>Provide an initial response within 2 hours</li>
                <li>Escalate to management if needed</li>
                <li>Keep the customer informed of progress</li>
            </ul>
        </div>
    @endif

    <h4>Your Responsibilities as Assigned Agent:</h4>
    <ul>
        <li><strong>Initial Response:</strong> Acknowledge the ticket and provide an initial response within {{ $ticket->department->response_time ?? '24' }} hours</li>
        <li><strong>Investigation:</strong> Thoroughly investigate the customer's issue and gather necessary information</li>
        <li><strong>Communication:</strong> Keep the customer informed of progress and next steps</li>
        <li><strong>Resolution:</strong> Work towards resolving the issue within {{ $ticket->department->resolution_time ?? '72' }} hours</li>
        <li><strong>Documentation:</strong> Update the ticket with detailed notes and status changes</li>
        <li><strong>Escalation:</strong> Escalate to management if the issue is complex or requires additional resources</li>
    </ul>

    <div style="background-color: #e7f3ff; padding: 15px; border-radius: 6px; margin: 20px 0; border-left: 4px solid #007bff;">
        <h4 style="margin-top: 0;">💡 Best Practices</h4>
        <ul style="margin-bottom: 0;">
            <li>Read the entire ticket history before responding</li>
            <li>Use a professional and empathetic tone</li>
            <li>Provide clear, step-by-step instructions when applicable</li>
            <li>Ask clarifying questions if the issue is unclear</li>
            <li>Set realistic expectations for resolution timeline</li>
            <li>Follow up proactively if waiting for customer response</li>
        </ul>
    </div>

    @if($ticket->replies && $ticket->replies->count() > 0)
        <div style="background-color: #fff3cd; color: #856404; padding: 15px; border-radius: 6px; margin: 20px 0; border-left: 4px solid #ffc107;">
            <h4 style="margin-top: 0;">📝 Previous Activity</h4>
            <p>This ticket has {{ $ticket->replies->count() }} previous {{ $ticket->replies->count() === 1 ? 'reply' : 'replies' }}. Please review the complete conversation history before responding.</p>
        </div>
    @endif

    <div class="footer">
        <p><strong>Department Information:</strong></p>
        <p>
            Department: {{ $ticket->department->name ?? 'General Support' }}<br>
            Response SLA: {{ $ticket->department->response_time ?? '24' }} hours<br>
            Resolution SLA: {{ $ticket->department->resolution_time ?? '72' }} hours<br>
            Department Manager: {{ $ticket->department->manager->name ?? 'Not assigned' }}
        </p>

        <p><strong>Escalation Contacts:</strong></p>
        <p>
            Department Manager: {{ $ticket->department->manager->email ?? 'Not available' }}<br>
            System Administrator: admin@safexpress.com<br>
            Emergency Escalation: +1 (555) 123-4567 ext. 911
        </p>

        <p><strong>Resources:</strong></p>
        <ul style="font-size: 12px;">
            <li><a href="{{ route('helpdesk.knowledge-base.index') }}">Knowledge Base</a> - Search for solutions and documentation</li>
            <li><a href="{{ route('helpdesk.admin.index') }}">Admin Dashboard</a> - Department statistics and management tools</li>
            <li>Internal Wiki - Company policies and procedures</li>
        </ul>

        <hr style="margin: 20px 0;">
        <p style="font-size: 12px; color: #999;">
            This is an automated notification from the {{ config('app.name') }} helpdesk system.
            <br>
            You are receiving this because you have been assigned to this support ticket.
            <br>
            © {{ date('Y') }} {{ config('app.name') }}. All rights reserved.
        </p>
    </div>
</body>
</html>
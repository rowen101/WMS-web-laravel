<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>New Ticket Assignment - {{ config('app.name') }}</title>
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
            background-color: #f8f9fa;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            text-align: center;
        }
        .ticket-info {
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
        .ticket-content {
            background-color: #e9ecef;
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
    </style>
</head>
<body>
    <div class="header">
        <h1>{{ config('app.name') }} - New Support Ticket</h1>
    </div>

    <p>Hello,</p>

    <p>A new support ticket has been created and assigned to your department. Please review the details below and take appropriate action.</p>

    <div class="ticket-info {{ $ticket->priority === 'high' ? 'urgent' : '' }}">
        <h3>Ticket Details</h3>
        <p><strong>Ticket ID:</strong> #{{ $ticket->id }}</p>
        <p><strong>Subject:</strong> {{ $ticket->subject }}</p>
        <p><strong>Status:</strong> <span class="status-badge status-{{ strtolower($ticket->status) }}">{{ ucfirst($ticket->status) }}</span></p>
        <p><strong>Priority:</strong> <span class="priority-{{ strtolower($ticket->priority) }}">{{ ucfirst($ticket->priority) }}</span></p>
        <p><strong>Department:</strong> {{ $ticket->department->name ?? 'General Support' }}</p>
        <p><strong>Created:</strong> {{ $ticket->created_at->format('F j, Y \a\t g:i A') }}</p>
        @if($ticket->assignedTo)
            <p><strong>Assigned to:</strong> {{ $ticket->assignedTo->name }}</p>
        @else
            <p><strong>Status:</strong> <span style="color: #dc3545;">Unassigned</span></p>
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
    </div>

    <div class="ticket-content">
        <h4>Customer Message:</h4>
        <div style="background: white; padding: 10px; border-radius: 4px; border: 1px solid #ddd;">
            {!! nl2br(e($ticket->description)) !!}
        </div>
    </div>

    @if($ticket->attachments && $ticket->attachments->count() > 0)
        <div class="ticket-content">
            <h4>Attachments:</h4>
            <ul>
                @foreach($ticket->attachments as $attachment)
                    <li>{{ $attachment->original_name }} ({{ $attachment->file_size_formatted }})</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div style="text-align: center;">
        <a href="{{ $ticketUrl }}" class="button">View & Respond to Ticket</a>
    </div>

    @if($ticket->priority === 'high')
        <div style="background-color: #f8d7da; color: #721c24; padding: 15px; border-radius: 6px; margin: 20px 0; border-left: 4px solid #dc3545;">
            <h4 style="margin-top: 0;">⚠️ High Priority Ticket</h4>
            <p>This ticket has been marked as high priority. Please review and respond as soon as possible according to your SLA requirements.</p>
        </div>
    @endif

    <h4>Next Steps:</h4>
    <ul>
        <li>Review the customer's request and any attachments</li>
        <li>Assign the ticket to an appropriate agent if not already assigned</li>
        <li>Respond to the customer within the expected timeframe</li>
        <li>Update the ticket status as you work on the issue</li>
        <li>Close the ticket once the issue is resolved</li>
    </ul>

    <div class="footer">
        <p><strong>SLA Information:</strong></p>
        <ul>
            <li>Response Time: {{ $ticket->department->response_time ?? '24 hours' }}</li>
            <li>Resolution Time: {{ $ticket->department->resolution_time ?? '72 hours' }}</li>
        </ul>

        <hr style="margin: 20px 0;">
        <p style="font-size: 12px; color: #999;">
            This is an automated notification from the {{ config('app.name') }} helpdesk system.
            <br>
            © {{ date('Y') }} {{ config('app.name') }}. All rights reserved.
        </p>
    </div>
</body>
</html>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Ticket Update - {{ config('app.name') }}</title>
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
            background-color: #007bff;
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
        .button {
            display: inline-block;
            background-color: #007bff;
            color: white;
            padding: 12px 24px;
            text-decoration: none;
            border-radius: 6px;
            margin: 20px 0;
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
    </style>
</head>
<body>
    <div class="header">
        <h1>{{ config('app.name') }}</h1>
        <p>Your Support Ticket Has Been Updated</p>
    </div>

    <p>Hello {{ $ticket->customer_name }},</p>

    <p>We wanted to let you know that your support ticket has been updated. Here are the details:</p>

    <div class="ticket-info">
        <h3>Ticket Information</h3>
        <p><strong>Ticket ID:</strong> #{{ $ticket->id }}</p>
        <p><strong>Subject:</strong> {{ $ticket->subject }}</p>
        <p><strong>Current Status:</strong> <span class="status-badge status-{{ strtolower($ticket->status) }}">{{ ucfirst($ticket->status) }}</span></p>
        <p><strong>Priority:</strong> <span class="priority-{{ strtolower($ticket->priority) }}">{{ ucfirst($ticket->priority) }}</span></p>
        <p><strong>Last Updated:</strong> {{ $ticket->updated_at->format('F j, Y \a\t g:i A') }}</p>
        @if($ticket->assignedTo)
            <p><strong>Assigned Agent:</strong> {{ $ticket->assignedTo->name }}</p>
        @endif
    </div>

    @if(!empty($changes))
        <div class="changes">
            <h4>What Changed:</h4>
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

    @if($ticket->status === 'resolved')
        <div style="background-color: #d1ecf1; color: #0c5460; padding: 15px; border-radius: 6px; margin: 20px 0; border-left: 4px solid #17a2b8;">
            <h4 style="margin-top: 0;">✅ Ticket Resolved</h4>
            <p>Great news! Your ticket has been marked as resolved. If you're satisfied with the resolution, no further action is needed.</p>
            <p>If you feel the issue hasn't been fully resolved, please reply to this ticket or contact us directly.</p>
        </div>
    @elseif($ticket->status === 'pending')
        <div style="background-color: #fff3cd; color: #856404; padding: 15px; border-radius: 6px; margin: 20px 0; border-left: 4px solid #ffc107;">
            <h4 style="margin-top: 0;">⏳ Waiting for Your Response</h4>
            <p>Your ticket is currently pending and waiting for additional information from you. Please check the ticket for any questions from our support team.</p>
        </div>
    @elseif($ticket->assignedTo)
        <div style="background-color: #d4edda; color: #155724; padding: 15px; border-radius: 6px; margin: 20px 0; border-left: 4px solid #28a745;">
            <h4 style="margin-top: 0;">👤 Assigned to Agent</h4>
            <p>Your ticket has been assigned to <strong>{{ $ticket->assignedTo->name }}</strong> who will be working on your case.</p>
        </div>
    @endif

    <div style="text-align: center;">
        <a href="{{ $ticketUrl }}" class="button">View Ticket Details</a>
    </div>

    <h4>What happens next?</h4>
    <ul>
        @if($ticket->status === 'resolved')
            <li>If you're satisfied with the resolution, your ticket will be automatically closed in 3 days</li>
            <li>If you need further assistance, please reply to the ticket</li>
            <li>You can rate your experience by visiting the ticket page</li>
        @elseif($ticket->status === 'pending')
            <li>Please provide the requested information as soon as possible</li>
            <li>Our team will continue working on your ticket once we receive your response</li>
        @else
            <li>Our support team will continue working on your ticket</li>
            <li>You'll receive updates as progress is made</li>
            <li>Feel free to add any additional information that might help</li>
        @endif
    </ul>

    <div class="footer">
        <p><strong>Need immediate assistance?</strong></p>
        <p>
            Email: <a href="mailto:support@safexpress.com">support@safexpress.com</a><br>
            Phone: +1 (555) 123-4567<br>
            Hours: Monday - Friday, 9:00 AM - 6:00 PM EST
        </p>

        <hr style="margin: 20px 0;">
        <p style="font-size: 12px; color: #999;">
            This is an automated notification from {{ config('app.name') }}. Please do not reply directly to this email.
            <br>
            To respond to your ticket, please use the "View Ticket Details" button above or visit our support portal.
            <br>
            © {{ date('Y') }} {{ config('app.name') }}. All rights reserved.
        </p>
    </div>
</body>
</html>
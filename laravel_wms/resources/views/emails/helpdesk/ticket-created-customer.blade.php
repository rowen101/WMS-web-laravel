<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Ticket Created - {{ config('app.name') }}</title>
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
            background-color: #e3f2fd;
            padding: 15px;
            border-radius: 6px;
            margin: 20px 0;
        }
        .ticket-details {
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
        .footer {
            margin-top: 30px;
            padding-top: 20px;
            border-top: 1px solid #eee;
            font-size: 14px;
            color: #666;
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
        .priority-high { color: #dc3545; }
        .priority-medium { color: #fd7e14; }
        .priority-low { color: #28a745; }
    </style>
</head>
<body>
    <div class="header">
        <h1>{{ config('app.name') }} - Support Ticket Created</h1>
    </div>

    <p>Dear {{ $ticket->customer_name }},</p>

    <p>Thank you for contacting our support team. We have received your request and created a support ticket for you.</p>

    <div class="ticket-info">
        <h3>Ticket Information</h3>
        <p><strong>Ticket ID:</strong> #{{ $ticket->id }}</p>
        <p><strong>Subject:</strong> {{ $ticket->subject }}</p>
        <p><strong>Status:</strong> <span class="status-badge status-{{ strtolower($ticket->status) }}">{{ ucfirst($ticket->status) }}</span></p>
        <p><strong>Priority:</strong> <span class="priority-{{ strtolower($ticket->priority) }}">{{ ucfirst($ticket->priority) }}</span></p>
        <p><strong>Department:</strong> {{ $ticket->department->name ?? 'General Support' }}</p>
        <p><strong>Created:</strong> {{ $ticket->created_at->format('F j, Y \a\t g:i A') }}</p>
    </div>

    <div class="ticket-details">
        <h4>Your Message:</h4>
        <div style="background: white; padding: 10px; border-radius: 4px;">
            {!! nl2br(e($ticket->description)) !!}
        </div>
    </div>

    <p>Our support team will review your request and respond as soon as possible. You can track the progress of your ticket using the link below:</p>

    <div style="text-align: center;">
        <a href="{{ $ticketUrl }}" class="button">View Ticket</a>
    </div>

    <h4>What happens next?</h4>
    <ul>
        <li>Your ticket has been assigned to our {{ $ticket->department->name ?? 'support' }} team</li>
        <li>You will receive email notifications when there are updates to your ticket</li>
        <li>You can reply to this email or use the ticket link above to add additional information</li>
        <li>Our team typically responds within {{ $ticket->department->response_time ?? '24 hours' }}</li>
    </ul>

    <div class="footer">
        <p><strong>Important:</strong> Please do not delete this email as it contains your ticket reference number (#{{ $ticket->id }}).</p>
        
        <p>If you need immediate assistance, please contact us at:</p>
        <ul>
            <li>Email: {{ config('mail.from.address') }}</li>
            <li>Phone: {{ config('app.support_phone', 'Contact your administrator') }}</li>
        </ul>

        <p>Thank you for choosing {{ config('app.name') }}!</p>
        
        <hr style="margin: 20px 0;">
        <p style="font-size: 12px; color: #999;">
            This is an automated message. Please do not reply directly to this email address.
            <br>
            © {{ date('Y') }} {{ config('app.name') }}. All rights reserved.
        </p>
    </div>
</body>
</html>
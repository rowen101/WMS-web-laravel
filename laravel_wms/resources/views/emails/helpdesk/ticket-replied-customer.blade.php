<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>New Reply to Your Ticket - {{ config('app.name') }}</title>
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
        .reply-content {
            background-color: #f8f9fa;
            padding: 20px;
            border-radius: 6px;
            margin: 20px 0;
            border-left: 4px solid #28a745;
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
        .agent-info {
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
    </style>
</head>
<body>
    <div class="header">
        <h1>{{ config('app.name') }}</h1>
        <p>New Reply to Your Support Ticket</p>
    </div>

    <p>Hello {{ $ticket->customer_name }},</p>

    <p>Great news! Our support team has replied to your ticket. Here are the details:</p>

    <div class="ticket-info">
        <h3>Ticket Information</h3>
        <p><strong>Ticket ID:</strong> #{{ $ticket->id }}</p>
        <p><strong>Subject:</strong> {{ $ticket->subject }}</p>
        <p><strong>Status:</strong> <span class="status-badge status-{{ strtolower($ticket->status) }}">{{ ucfirst($ticket->status) }}</span></p>
        <p><strong>Priority:</strong> <span class="priority-{{ strtolower($ticket->priority) }}">{{ ucfirst($ticket->priority) }}</span></p>
        <p><strong>Reply Date:</strong> {{ $reply->created_at->format('F j, Y \a\t g:i A') }}</p>
    </div>

    <div class="agent-info">
        <strong>Reply from:</strong> {{ $replyAuthor->name ?? 'Support Team' }}
        @if($replyAuthor && $replyAuthor->helpdesk_role)
            ({{ ucfirst($replyAuthor->helpdesk_role) }})
        @endif
        <br>
        <strong>Department:</strong> {{ $ticket->department->name ?? 'General Support' }}
    </div>

    <div class="reply-content">
        <h4>Support Team Response:</h4>
        <div style="white-space: pre-wrap; word-wrap: break-word;">{{ $reply->message }}</div>
        
        @if($reply->attachments && $reply->attachments->count() > 0)
            <div class="attachments">
                <h5>Attachments:</h5>
                @foreach($reply->attachments as $attachment)
                    <span class="attachment-item">📎 {{ $attachment->original_name }}</span>
                @endforeach
                <p style="font-size: 12px; margin-top: 10px;">
                    <em>View attachments by clicking the "View Full Conversation" button below.</em>
                </p>
            </div>
        @endif
    </div>

    @if($ticket->status === 'resolved')
        <div style="background-color: #d1ecf1; color: #0c5460; padding: 15px; border-radius: 6px; margin: 20px 0; border-left: 4px solid #17a2b8;">
            <h4 style="margin-top: 0;">✅ Issue Resolved</h4>
            <p>Our team believes your issue has been resolved. If you're satisfied with the solution, no further action is needed.</p>
            <p><strong>Important:</strong> This ticket will be automatically closed in 3 days if no response is received.</p>
        </div>
    @elseif($ticket->status === 'pending')
        <div style="background-color: #fff3cd; color: #856404; padding: 15px; border-radius: 6px; margin: 20px 0; border-left: 4px solid #ffc107;">
            <h4 style="margin-top: 0;">⏳ Your Response Needed</h4>
            <p>Our team is waiting for additional information from you. Please review the response above and provide any requested details.</p>
        </div>
    @else
        <div style="background-color: #d4edda; color: #155724; padding: 15px; border-radius: 6px; margin: 20px 0; border-left: 4px solid #28a745;">
            <h4 style="margin-top: 0;">💬 Conversation Active</h4>
            <p>Our team is actively working on your ticket. Feel free to reply if you have additional questions or information.</p>
        </div>
    @endif

    <div style="text-align: center;">
        <a href="{{ $ticketUrl }}" class="button">View Full Conversation</a>
    </div>

    <h4>How to respond:</h4>
    <ul>
        <li>Click the "View Full Conversation" button above to see the complete ticket history</li>
        <li>Reply directly through our support portal for the fastest response</li>
        <li>Include any additional information that might help resolve your issue</li>
        @if($ticket->status === 'resolved')
            <li>If the issue isn't fully resolved, please let us know immediately</li>
            <li>Consider rating your experience to help us improve our service</li>
        @endif
    </ul>

    @if($ticket->status === 'resolved')
        <div style="background-color: #f8f9fa; padding: 15px; border-radius: 6px; margin: 20px 0;">
            <h4>Rate Your Experience</h4>
            <p>We'd love to hear about your experience with our support team. Your feedback helps us improve our service.</p>
            <div style="text-align: center; margin: 15px 0;">
                <a href="{{ $ticketUrl }}?action=rate&rating=5" style="background-color: #28a745; color: white; padding: 8px 16px; text-decoration: none; border-radius: 4px; margin: 0 5px;">😊 Excellent</a>
                <a href="{{ $ticketUrl }}?action=rate&rating=4" style="background-color: #17a2b8; color: white; padding: 8px 16px; text-decoration: none; border-radius: 4px; margin: 0 5px;">😐 Good</a>
                <a href="{{ $ticketUrl }}?action=rate&rating=2" style="background-color: #ffc107; color: white; padding: 8px 16px; text-decoration: none; border-radius: 4px; margin: 0 5px;">😞 Poor</a>
            </div>
        </div>
    @endif

    <div class="footer">
        <p><strong>Need immediate assistance?</strong></p>
        <p>
            Email: <a href="mailto:support@safexpress.com">support@safexpress.com</a><br>
            Phone: +1 (555) 123-4567<br>
            Hours: Monday - Friday, 9:00 AM - 6:00 PM EST
        </p>

        <p><strong>Tips for faster resolution:</strong></p>
        <ul style="font-size: 12px;">
            <li>Reply through our support portal rather than email</li>
            <li>Include screenshots or error messages when relevant</li>
            <li>Provide step-by-step details of any issues</li>
            <li>Keep your ticket ID (#{{ $ticket->id }}) handy for reference</li>
        </ul>

        <hr style="margin: 20px 0;">
        <p style="font-size: 12px; color: #999;">
            This is an automated notification from {{ config('app.name') }}. Please do not reply directly to this email.
            <br>
            To respond to your ticket, please use the "View Full Conversation" button above or visit our support portal.
            <br>
            © {{ date('Y') }} {{ config('app.name') }}. All rights reserved.
        </p>
    </div>
</body>
</html>
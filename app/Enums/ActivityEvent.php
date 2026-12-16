<?php

namespace App\Enums;

enum ActivityEvent: string
{
    case ClientCreated = 'client_created';
    case ClientUpdated = 'client_updated';
    case StageTransitioned = 'stage_transitioned';
    case PortalOpened = 'portal_opened';
    case PortalLinkSent = 'portal_link_sent';
    case PortalLinkRotated = 'portal_link_rotated';
    case ChecklistItemAdded = 'checklist_item_added';
    case ChecklistItemRemoved = 'checklist_item_removed';
    case DocumentUploaded = 'document_uploaded';
    case DocumentApproved = 'document_approved';
    case DocumentRejected = 'document_rejected';
    case ReminderSent = 'reminder_sent';
    case ReviewRequested = 'review_requested';
}

<?php

namespace App\Enums;

class NotificationTypeEnum
{
    const LEAD_CREATED = 'lead.created';
    const LEAD_UPDATED = 'lead.updated';
    const VISIT_CREATED = 'visit.created';
    const REVISIT_CREATED = 'visit.revisit';
    const REQUIREMENT_CREATED = 'requirement.created';
    const ANNOUNCEMENT_CREATED = 'announcement.created';
    const FOLLOWUP = 'followup';
    const DEALER_DELIVERY = 'dealer.delivery';
    const WORKPLAN_CREATED = 'workplan.created';
    const LEAD_STATUS_CHANGED = 'lead.status.changed';
    const VISIT_STATUS_CHANGED = 'visit.status.changed';
    const REQUIREMENT_STATUS_UPDATED = 'requirement.status.updated';
}

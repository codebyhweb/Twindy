<?php
/**
 * DUO PLAY - Partner Status API
 * PRD Section 10: GET /api/partner/status
 */
require_once dirname(__DIR__, 2) . '/includes/auth.php';
require_once dirname(__DIR__, 2) . '/includes/functions.php';

$partner = Auth::getPartner();
jsonSuccess(['partner' => $partner]);


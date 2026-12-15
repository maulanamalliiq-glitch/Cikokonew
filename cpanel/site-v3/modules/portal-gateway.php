<?php
declare(strict_types=1);
/**
 * Cikoko web-to-mobile gateway (2582). No bearer token is exposed to the browser.
 * The existing Mobile API remains the only business-rule and authorization layer.
 * This file is loaded only after the website bootstrap starts an authenticated session.
 */
const CK_PORTAL_BANK_ACTIONS = [
    'bank_members' => 'members',
    'bank_archive_2026' => 'archive_2026',
    'bank_archive_historical' => 'archive_historical',
    'bank_member_set' => 'member_set',
    'bank_archive_link' => 'archive_link_set',
];

function ck_portal_actions(): array {
    // Method whitelist. A newly added API action is not automatically web-accessible.
    $get = [
      'me','permissions','foundation_status','history','activity_mine','events','chat','chat_inbox','chat_threads',
      'admin_reports','officer_reports','officer_report_detail','officer_report_photo',
      'officer_waris','territory_monitoring','archives','role_permissions',
      'accounts_list','admin_push_diagnostics','admin_push_accounts',
      'pjlp_sick_list','pjlp_sick_photo','pjlp_me','pjlp_calendar','pjlp_list','pjlp_admin_accounts','pjlp_officials',
      'pjlp_self_dashboard','pjlp_monitor_dashboard','pjlp_month_pdf','pjlp_team_pdf',
      'pjlp_daily_report_photo','pjlp_attendance_photo','pjlp_evidence_photo','pjlp_pdf','pjlp_preview',
      'pppk_list','pppk_detail','pppk_photo',
      'pppk_staff_attendance_me','pppk_staff_leave_me','pppk_staff_leave_admin',
      'rt_rw_list','rt_rw_detail','rt_rw_officers','rt_rw_signer_status','rt_rw_pdf',
      'civic_catalog','civic_list','civic_recap','civic_detail','civic_pdf',
      'boarding_list','document_detail','waris_attachment','waris_witness_capabilities',
      'v211_ppsu_list','v211_ppsu_detail','v211_ppsu_photo',
      'review_admin','dynamic_modules','integrated_services','content','boarding_public',
      'chat_diagnostics','bank_members','bank_archive_2026','bank_archive_historical'
    ];
    $post = [
      'accounts_role_update','accounts_create','accounts_status_update','accounts_password_reset','accounts_email_update',
      'accounts_delete','role_permissions','profile_update','content_create','archive_create',
      'report','status','officer_report_decide','event_read','event_read_all',
      'chat_send','chat_reply','chat_presence','admin_push_send',
      'pjlp_sick_review','pjlp_apply','pjlp_review','pjlp_cancel','pjlp_balance_set','pjlp_employee_save',
      'pjlp_holiday_set','pjlp_official_save','pjlp_number_set',
      'pjlp_attendance_submit','pjlp_daily_report_open','pjlp_daily_report_submit',
      'pjlp_schedule_save','pjlp_job_assign','pjlp_job_progress','pjlp_month_approve','pjlp_location_save',
      'pppk_save','pppk_upload','pppk_submit','pppk_review',
      'pppk_staff_punch','pppk_staff_report','pppk_staff_leave_apply','pppk_staff_leave_review',
      'pppk_staff_leave_setting','rt_rw_submit','rt_rw_decide','rt_rw_reaffirm',
      'rt_rw_officer_assign','rt_rw_signer_upload',
      'v211_ppsu_submit',
      'civic_submit','civic_edit','civic_review','civic_pin_set',
      'boarding_save','boarding_verify','waris','waris_stage','waris_format',
      'waris_request_correction','waris_resubmit','waris_add_witnesses',
      'account_request','account_request_resolve','admin_waris_date','bank_member_set','bank_archive_link'
    ];
    $map=[]; foreach($get as $action)$map[$action]['GET']=true;
    foreach($post as $action)$map[$action]['POST']=true;
    return $map;
}
/** Only mint the identity already authenticated in the server-side website session. */
function ck_portal_actor(): ?array {
    if (is_admin()) {
        $administrator = db_read('admin');
        return ['user_id'=>'admin','username'=>(string)($administrator['username']??'admin'),'user_role'=>'admin'];
    }
    $id=(string)($_SESSION['portal_uid']??'');
    $role=(string)($_SESSION['portal_role']??'');
    if ($id==='' || $role==='') return null;
    foreach(db_read('portal_users') as $row){
        if (!is_array($row))continue;
        if (hash_equals((string)($row['id']??''),$id)
            && !empty($row['active']) && hash_equals((string)($row['role']??''),$role)) {
            return ['user_id'=>$id,'username'=>(string)($row['username']??''),'user_role'=>$role];
        }
    }
    return null;
}
function ck_portal_fail(int $code,string $message): never {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode(['ok'=>false,'error'=>$message],JSON_UNESCAPED_UNICODE);
    exit;
}
/**
 * The proxy is deliberately same-origin: the destination is a fixed server-controlled
 * URL (never a query/header value). Configure a different domain with CIKOKO_API_ORIGIN.
 */
function ck_portal_api_origin(): string {
    $origin=(string)(getenv('CIKOKO_API_ORIGIN')?:'https://datawebs.my.id');
    $parts=parse_url($origin);
    if(!is_array($parts)||!in_array($parts['scheme']??'', ['https'],true)
      ||!preg_match('/^[a-zA-Z0-9.-]+$/D',(string)($parts['host']??''))
      ||isset($parts['user'])||isset($parts['pass'])||isset($parts['query'])||isset($parts['fragment'])
      ||!empty($parts['path'])||isset($parts['port'])) {
      ck_portal_fail(503,'Alamat API internal belum dikonfigurasi dengan aman.');
    }
    return rtrim($origin,'/');
}
function ck_portal_gateway(): never {
    header('Cache-Control: no-store, private');
    header('X-Content-Type-Options: nosniff');
    $actor=ck_portal_actor();
    if(!$actor)ck_portal_fail(401,'Sesi website berakhir atau akun tidak aktif. Login ulang.');
    $action=(string)($_GET['action']??'');
    $method=strtoupper((string)($_SERVER['REQUEST_METHOD']??'GET'));
    if(!preg_match('/^[a-z][a-z0-9_]{0,70}$/D',$action)
       ||!isset(ck_portal_actions()[$action][$method]))ck_portal_fail(404,'Layanan tidak tersedia melalui website.');
    if(isset(CK_PORTAL_BANK_ACTIONS[$action])&&$actor['user_role']!=='admin')ck_portal_fail(403,'Hanya Super Admin.');
    if($method==='POST'){
        $csrf=(string)($_SERVER['HTTP_X_CIKOKO_CSRF']??$_POST['csrf']??'');
        if($csrf===''||!hash_equals(csrf(),$csrf))ck_portal_fail(419,'Sesi keamanan berubah. Muat ulang halaman.');
    }
    // The mobile API is authoritative, but never expose credential-management
    // or permission administration to a non-Super-Admin website account.
    if(in_array($action,['foundation_status','accounts_role_update','accounts_list','accounts_create','accounts_delete','accounts_password_reset',
      'accounts_status_update','accounts_email_update','role_permissions','admin_push_send','admin_push_accounts'],true)
       && $actor['user_role']!=='admin')ck_portal_fail(403,'Hanya Super Admin.');
    if(in_array($action,['pjlp_sick_list','pjlp_sick_photo','pjlp_sick_review'],true)&&!in_array($actor['user_role'],['admin','admin_kelurahan'],true))ck_portal_fail(403,'Hanya Admin berwenang.');
    if(!function_exists('curl_init'))ck_portal_fail(503,'Ekstensi PHP cURL harus diaktifkan pada hosting.');

    require_once dirname(__DIR__,2).'/mobile-api/bootstrap.php';
    // Authentication and CSRF have been checked. Do not hold the PHP session
    // lock during a slow internal HTTP request.
    if(session_status()===PHP_SESSION_ACTIVE)session_write_close();
    try {
        $db=mobile_db();
        $token=bin2hex(random_bytes(32));
        $hash=hash('sha256',$token);
        $db->prepare('INSERT INTO mobile_tokens(token_hash,user_id,username,user_role,expires_at) VALUES (?,?,?,?,DATE_ADD(NOW(), INTERVAL 3 MINUTE))')
          ->execute([$hash,$actor['user_id'],$actor['username'],$actor['user_role']]);
    } catch(Throwable $e) {
        error_log('[Cikoko portal] Temporary API identity unavailable: '.get_class($e));
        ck_portal_fail(503,'Sesi API belum dapat dibuat. Tekan Perbarui atau login ulang.');
    }
    // ck_portal_fail() exits; a shutdown cleanup also covers those paths.
    $cleaned=false;
    $cleanup=static function()use($db,$hash,&$cleaned):void {
        if($cleaned)return;
        try{$db->prepare('DELETE FROM mobile_tokens WHERE token_hash=?')->execute([$hash]);$cleaned=true;}
        catch(Throwable $e){error_log('[Cikoko portal token cleanup] '.get_class($e));}
    };
    register_shutdown_function($cleanup);

    try {
        $parameters=$_GET;
        unset($parameters['action']);
        foreach($parameters as $key=>$value){
            if(!preg_match('/^[a-z][a-z0-9_]{0,50}$/D',(string)$key)||is_array($value))unset($parameters[$key]);
        }
        if(count($parameters)>24)ck_portal_fail(422,'Terlalu banyak parameter.');
        $parameters=['action'=>CK_PORTAL_BANK_ACTIONS[$action]??$action]+$parameters;
        // PPSU memakai endpoint v211.php di aplikasi; hanya empat aksi di whitelist.
        $script=isset(CK_PORTAL_BANK_ACTIONS[$action])?'bank_sampah_2610.php':
            match (true) {
                $action==='activity_mine' => 'activity_reports.php',
                str_starts_with($action,'v211_ppsu_') => 'v211.php',
                default => 'index.php',
            };
        $url=ck_portal_api_origin().'/mobile-api/'.$script.'?'.http_build_query($parameters,'','&',PHP_QUERY_RFC3986);
        $curl=curl_init($url);
        curl_setopt_array($curl,[
            CURLOPT_RETURNTRANSFER=>true,CURLOPT_HEADER=>true,CURLOPT_CONNECTTIMEOUT=>8,
            CURLOPT_TIMEOUT=>40,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_MAXREDIRS=>0,
            CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,
            CURLOPT_HTTPHEADER=>['Authorization: Bearer '.$token,'Accept: application/json, application/pdf'],
            CURLOPT_USERAGENT=>'CikokoWebsiteGateway/2582',
            CURLOPT_PROTOCOLS=>CURLPROTO_HTTPS,
        ]);
        if($method==='POST') {
            curl_setopt($curl,CURLOPT_POST,true);
            if(!empty($_FILES)){
                $fields=[];
                foreach($_POST as $k=>$value)if(is_string($value)&&$k!=='csrf')$fields[$k]=$value;
                $size=0;
                foreach($_FILES as $key=>$file){
                    if(!is_array($file)||!is_string($key)||!preg_match('/^[a-z0-9_]{1,60}$/D',$key))ck_portal_fail(422,'Nama lampiran tidak valid.');
                    if(($file['error']??UPLOAD_ERR_NO_FILE)===UPLOAD_ERR_NO_FILE)continue;
                    $size+=(int)($file['size']??0);
                    if(($file['error']??0)!==UPLOAD_ERR_OK||$size>24*1024*1024
                       ||(int)$file['size']>4*1024*1024||!is_uploaded_file((string)$file['tmp_name']))ck_portal_fail(422,'Lampiran gagal atau melebihi 4 MB per foto.');
                    $mime=(new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
                    if(!in_array($mime,['image/jpeg','image/png','image/webp','application/pdf'],true))ck_portal_fail(422,'Jenis lampiran tidak diperbolehkan.');
                    $fields[$key]=new CURLFile($file['tmp_name'],$mime,basename((string)($file['name']??'lampiran')));
                }
                curl_setopt($curl,CURLOPT_POSTFIELDS,$fields);
            }else{
                $raw=file_get_contents('php://input',false,null,0,6000001);
                if($raw===false||strlen($raw)>6000000)ck_portal_fail(413,'Permintaan terlalu besar.');
                if($raw!==''&&!is_array(json_decode($raw,true)))ck_portal_fail(422,'Data JSON tidak valid.');
                curl_setopt($curl,CURLOPT_HTTPHEADER,['Authorization: Bearer '.$token,'Content-Type: application/json','Accept: application/json, application/pdf']);
                curl_setopt($curl,CURLOPT_POSTFIELDS,$raw?:'{}');
            }
        }
        $response=curl_exec($curl);
        $error=curl_error($curl);
        $status=(int)curl_getinfo($curl,CURLINFO_HTTP_CODE);
        $headerLen=(int)curl_getinfo($curl,CURLINFO_HEADER_SIZE);
        $mime=(string)curl_getinfo($curl,CURLINFO_CONTENT_TYPE);
        curl_close($curl);
        if($response===false||$status<100) {
            error_log('[Cikoko portal proxy] '.$error);
            ck_portal_fail(503,'API Cikoko belum dapat dijangkau oleh server website.');
        }
        if($status>=300&&$status<400)ck_portal_fail(502,'API mengirim pengalihan yang tidak diizinkan.');
        $payload=substr($response,$headerLen);
        $pdf=str_starts_with(strtolower($mime),'application/pdf');
        $image=str_starts_with(strtolower($mime),'image/jpeg')||str_starts_with(strtolower($mime),'image/png')||str_starts_with(strtolower($mime),'image/webp');
        if(!$pdf&&!$image&&!str_contains(strtolower($mime),'application/json'))ck_portal_fail(502,'API mengembalikan format yang tidak sesuai.');
        http_response_code($status);
        header('Content-Type: '.($pdf?'application/pdf':($image?explode(';',$mime)[0]:'application/json; charset=utf-8')));
        header('Content-Disposition: '.($pdf?'inline; filename="dokumen-cikoko.pdf"':'inline'));
        echo $payload;
    } catch(Throwable $e) {
        error_log('[Cikoko portal] Gateway failed: '.get_class($e));
        ck_portal_fail(503,'Layanan portal belum dapat dijangkau. Tekan Perbarui.');
    } finally {
        $cleanup();
    }
    exit;
}

<?php 
if (!defined("WHMCS")) { 
    die("This file cannot be accessed directly"); 
} 

use WHMCS\Database\Capsule; 

/**
 * Get module config value from DB (tbladdonmodules)
 */
function popup_manager_get_config($setting, $default = null) {
    try {
        $value = Capsule::table('tbladdonmodules')
            ->where('module', 'popup_manager')
            ->where('setting', $setting)
            ->value('value');
        return $value ?? $default;
    } catch (\Exception $e) {
        return $default;
    }
}

/**
 * Render Popup Modal
 */
function popup_manager_render($popup) 
{ 
    $title = htmlspecialchars($popup->title, ENT_QUOTES); 

    // ✅ mode from DB
    $mode = popup_manager_get_config('mode', 'plain');

    $msg = $popup->message;

    if ($mode === 'plain') {
        // Plain Mode → শুধু টেক্সট
        $msg = strip_tags($msg);
        $msg = htmlspecialchars($msg, ENT_QUOTES);
    } else {
        // HTML Mode → safe HTML 그대로 render
        $msg = $msg;
    }

    return <<<HTML
    <link href="https://cdn.jsdelivr.net/npm/aos@2.3.4/dist/aos.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/aos@2.3.4/dist/aos.js"></script>
    <script>AOS.init();</script>

    <style>
      #popupManagerModal .modal-content {
          border-radius: 16px;
          border: none;
          box-shadow: 0 8px 30px rgba(0,0,0,0.35);
          overflow: hidden;
      }
      #popupManagerModal .modal-header {
          background: linear-gradient(135deg, #007bff, #6610f2);
          border: none;
          padding: 1.2rem;
      }
      #popupManagerModal .modal-title {
          font-size: 1.25rem;
          font-weight: 600;
          letter-spacing: 0.5px;
          color: #fff;
      }
      #popupManagerModal .modal-body {
          padding: 1.5rem;
          font-size: 16px;
          line-height: 1.6;
          color: #333;
          background: #f9f9fb;
          white-space: pre-line;
      }
      #popupManagerModal .modal-footer {
          border: none;
          padding: 1rem;
          background: #f1f1f5;
      }
      #popupManagerModal .btn-primary {
          border-radius: 30px;
          padding: 0.5rem 1.5rem;
          font-weight: 500;
      }
      #popupManagerModal .close {
          font-size: 1.4rem;
          opacity: 0.9;
      }
    </style>

    <div class="modal fade" id="popupManagerModal" tabindex="-1" role="dialog">
      <div class="modal-dialog modal-dialog-centered modal-lg" role="document" data-aos="zoom-in" data-aos-duration="600">
        <div class="modal-content">
          <div class="modal-header">
            <h5 class="modal-title">{$title}</h5>
            <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
          </div>
          <div class="modal-body">
            {$msg}
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-primary" data-dismiss="modal">Okay</button>
          </div>
        </div>
      </div>
    </div>

    <script>
    jQuery(document).ready(function(){
        jQuery('#popupManagerModal').modal('show');
    });
    </script>
HTML; 
} 

/**
 * Client Area popup (only dashboard)
 */
add_hook('ClientAreaFooterOutput', 1, function($vars) { 
    if ($vars['filename'] === 'clientarea' && empty($vars['action'])) { 
        $popup = Capsule::table('mod_popup_manager') 
            ->where('status', 'active') 
            ->where('scope', 'client') 
            ->orderBy('id', 'desc') 
            ->first(); 
        if ($popup) { 
            return popup_manager_render($popup); 
        } 
    } 
}); 

/**
 * Public Area popup (only homepage when logged out)
 */
add_hook('ClientAreaFooterOutput', 2, function($vars) { 
    if ($vars['filename'] === 'index' && !isset($_SESSION['uid'])) { 
        $popup = Capsule::table('mod_popup_manager') 
            ->where('status', 'active') 
            ->where('scope', 'public') 
            ->orderBy('id', 'desc') 
            ->first(); 
        if ($popup) { 
            return popup_manager_render($popup); 
        } 
    } 
}); 

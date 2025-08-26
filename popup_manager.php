<?php 
if (!defined("WHMCS")) { 
    die("This file cannot be accessed directly"); 
} 

use WHMCS\Database\Capsule; 

function popup_manager_config() 
{ 
    return [ 
        "name" => "Popup Manager", 
        "description" => "Manage pop-up notifications for Client Area & Public Area.", 
        "author" => "Md Abdur Razzak", 
        "version" => "4.0", 
        "fields" => [
            "mode" => [
                "FriendlyName" => "Message Mode",
                "Type" => "dropdown",
                "Options" => "plain,html",
                "Default" => "plain",
                "Description" => "Choose whether popup messages will be Plain Text or allow Basic HTML.",
            ],
        ],
    ]; 
} 

function popup_manager_activate() 
{ 
    try { 
        Capsule::schema()->create('mod_popup_manager', function ($table) { 
            $table->increments('id'); 
            $table->string('title'); 
            $table->longText('message'); 
            $table->enum('scope', ['client', 'public'])->default('client'); 
            $table->enum('status', ['active', 'inactive'])->default('inactive'); 
            $table->timestamps(); 
        }); 
    } catch (\Exception $e) { 
        return ['status' => 'error', 'description' => 'Unable to create table: ' . $e->getMessage()]; 
    } 
    return ['status' => 'success', 'description' => 'Popup Manager activated successfully']; 
} 

function popup_manager_deactivate() 
{ 
    try { 
        Capsule::schema()->dropIfExists('mod_popup_manager'); 
    } catch (\Exception $e) { 
        return ['status' => 'error', 'description' => 'Unable to drop table: ' . $e->getMessage()]; 
    } 
    return ['status' => 'success', 'description' => 'Popup Manager deactivated successfully']; 
} 

/** 
 * Sanitize message content 
 */ 
function popup_manager_clean_html($html, $mode = "plain") { 
    if ($mode === "html") {
        $allowed = '<p><br><b><i><u><strong><em><ul><ol><li><a>';
        $clean = strip_tags($html, $allowed);
        $clean = preg_replace_callback('/<a\s+[^>]*href=["\']?([^"\'>\s]+)["\']?[^>]*>/i', function ($matches) { 
            $url = $matches[1]; 
            if (stripos($url, 'javascript:') === 0) { 
                return '<a>'; 
            } 
            return '<a href="' . htmlspecialchars($url, ENT_QUOTES) . '" target="_blank" rel="noopener">'; 
        }, $clean);
        return $clean;
    } else {
        return trim(strip_tags($html));
    }
} 

function popup_manager_output($vars) 
{ 
    $action = isset($_REQUEST['action']) ? $_REQUEST['action'] : ''; 
    $mode   = $vars['mode'] ?? 'plain'; 

    // Delete 
    if ($action == "delete" && isset($_GET['id'])) { 
        Capsule::table('mod_popup_manager')->where('id', intval($_GET['id']))->delete(); 
        echo '<div class="alert alert-success">Popup deleted successfully!</div>'; 
    } 

    // Edit 
    if ($action == "edit" && isset($_GET['id'])) { 
        $id = intval($_GET['id']); 
        $popup = Capsule::table('mod_popup_manager')->where('id', $id)->first(); 

        if ($_POST) { 
            Capsule::table('mod_popup_manager')->where('id', $id)->update([ 
                'title' => $_POST['title'], 
                'message' => popup_manager_clean_html($_POST['message'], $mode), 
                'scope' => $_POST['scope'], 
                'status' => $_POST['status'], 
                'updated_at' => date("Y-m-d H:i:s"), 
            ]); 
            echo '<div class="alert alert-success">Popup updated successfully!</div>'; 
            $popup = Capsule::table('mod_popup_manager')->where('id', $id)->first(); 
        } 

        echo popup_manager_form("Edit Popup", $popup, "?module=popup_manager&action=edit&id={$id}"); 
        return; 
    } 

    // Add 
    if ($action == "add") { 
        if ($_POST) { 
            Capsule::table('mod_popup_manager')->insert([ 
                'title' => $_POST['title'], 
                'message' => popup_manager_clean_html($_POST['message'], $mode), 
                'scope' => $_POST['scope'], 
                'status' => $_POST['status'], 
                'created_at' => date("Y-m-d H:i:s"), 
                'updated_at' => date("Y-m-d H:i:s"), 
            ]); 
            echo '<div class="alert alert-success">Popup added successfully!</div>'; 
        } 
        echo popup_manager_form("Add New Popup", null, "?module=popup_manager&action=add"); 
        return; 
    } 

    // List 
    echo '<a href="?module=popup_manager&action=add" class="btn btn-success">Add New Popup</a><br><br>'; 

    $popups = Capsule::table('mod_popup_manager')->orderBy('id', 'desc')->get(); 

    if (count($popups) > 0) { 
        echo '<table class="table table-bordered"> 
                <tr><th>ID</th><th>Title</th><th>Scope</th><th>Status</th><th>Created</th><th>Actions</th></tr>'; 
        foreach ($popups as $popup) { 
            echo "<tr> 
                    <td>{$popup->id}</td> 
                    <td>{$popup->title}</td> 
                    <td>" . ucfirst($popup->scope) . "</td> 
                    <td>{$popup->status}</td> 
                    <td>{$popup->created_at}</td> 
                    <td> 
                        <a href='?module=popup_manager&action=edit&id={$popup->id}' class='btn btn-sm btn-warning'>Edit</a> 
                        <a href='?module=popup_manager&action=delete&id={$popup->id}' class='btn btn-sm btn-danger' onclick=\"return confirm('Are you sure?')\">Delete</a> 
                    </td> 
                  </tr>"; 
        } 
        echo '</table>'; 
    } else { 
        echo '<div class="alert alert-info">No popups created yet.</div>'; 
    } 
} 

function popup_manager_form($title, $popup, $actionUrl) 
{ 
    $popupTitle = $popup ? htmlspecialchars($popup->title) : ''; 
    $popupMsg   = $popup ? $popup->message : ''; 

    $scopeClient = $popup && $popup->scope == 'client' ? 'selected' : ''; 
    $scopePublic = $popup && $popup->scope == 'public' ? 'selected' : ''; 
    $statusActive = $popup && $popup->status == 'active' ? 'selected' : ''; 
    $statusInactive = $popup && $popup->status == 'inactive' ? 'selected' : ''; 

    return <<<HTML
    <h2>{$title}</h2> 
    <form method="post" action="{$actionUrl}"> 
        <div class="form-group"> 
            <label>Title</label> 
            <input type="text" name="title" class="form-control" value="{$popupTitle}" required> 
        </div> 
        <div class="form-group"> 
            <label>Message</label> 
            <textarea name="message" class="form-control" rows="6" required>{$popupMsg}</textarea>
        </div> 
        <div class="form-group"> 
            <label>Show Popup In</label> 
            <select name="scope" class="form-control"> 
                <option value="client" {$scopeClient}>Client Area</option> 
                <option value="public" {$scopePublic}>Public Area (Homepage)</option> 
            </select> 
        </div> 
        <div class="form-group"> 
            <label>Status</label> 
            <select name="status" class="form-control"> 
                <option value="active" {$statusActive}>Enable</option> 
                <option value="inactive" {$statusInactive}>Disable</option> 
            </select> 
        </div> 
        <input type="submit" value="Save Popup" class="btn btn-primary"> 
    </form> 
HTML; 
} 

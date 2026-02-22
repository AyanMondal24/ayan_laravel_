<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Users;
use Illuminate\Http\Request;

class UserController extends Controller
{
    function index(Request $request)
    {
        $create_page = '';
        $searchval = $request->input('searchval') ?? '';
        $userType = $request->input('userType') ?? '';
        $sort_column = $request->input('sortColumn') ?? 'id';
        // $sort_order  = $this->input->post('sortOrder')=='desc' ? 'DESC': 'ASC';
        $sort_order = strtolower(
            $request->input('sortOrder') == 'desc' ? 'desc' : 'asc'
        );


        $pageno = $request->input('pageno') ?? 1;

        $per_page = (int) ($request->input('per_page') ?? 5);

        $offset = ($pageno - 1) * $per_page;

        $users = Users::getAllUsers($per_page, $offset, $sort_column, $sort_order, $searchval, $userType);

        $total_item =Users::total_data($searchval, $userType);

        $total_pages = ceil($total_item / $per_page);

        $firstDisabled = ($pageno == 1) ? 'disabled' : '';
        $firstPage = ($pageno == 1) ? 1 : 1;

        $range = 1;

        $create_page .= "<a href='javascript:void(0)' class='page-link $firstDisabled' data-id='$firstPage'>First</a>";

        if ($pageno > 1) {
            $create_page .= "<a href='javascript:void(0)' class='' data-id='" . ($pageno - 1) . "'><i class='bi bi-chevron-left'></i> </a>";
        }

        //first 2 page show
        for ($i = 1; $i <= min(2, $total_pages); $i++) {
            $active = ($pageno == $i) ? 'active' : '';
            $create_page .= "<a href='javascript:void(0)' class='" . $active . "' data-id='" . $i . "'>" . $i . "</a>";
        }

        if ($pageno > 4) {
            $create_page .= "<span class='page-dots'>...</span>";
        }
        $start = max(3, $pageno - $range);
        $end = min($total_pages - 2, $pageno + $range);

        for ($i = $start; $i <= $end; $i++) {
            if ($i <= 2 || $i > $total_pages - 2) continue;
            $active = ($pageno == $i) ? 'active' : '';
            $create_page .= "<a href='javascript:void(0)' class='" . $active . "'  data-id='" . $i . "'>" . $i . "</a>";
        }

        if ($pageno < $total_pages - 3) {
            $create_page .= "<span class='page-dots'>...</span>";
        }
        for ($i = max($total_pages - 1, 3); $i <= $total_pages; $i++) {
            $active = ($pageno == $i) ? 'active' : '';
            $create_page .= "<a href='javascript:void(0)' class='" . $active . "'  data-id='" . $i . "'>" . $i . "</a>";
        }

        if ($pageno < $total_pages) {
            $create_page .= "<a href='javascript:void(0)' class='' data-id='" . ($pageno + 1) . "'><i class='bi bi-chevron-right'></i> </a>";
        }

        $lastDisabled = ($pageno == $total_pages) ? 'disabled' : '';
        $lastPage = $total_pages;

        $create_page .= "<a href='javascript:void(0)' class='page-link $lastDisabled' data-id='$lastPage'>Last</a>";

        if ($request->ajax()) {
            return response()->json([
                "users" => $users,
                "pagination" => $create_page,
                "sortOrder" => $sort_order,
                "sortColumn"  => $sort_column,
                "offset" => $offset,
                "per_page" => $per_page,
                "total_item" => $total_item,
                "userType" => $userType,
            ]);
        } else {
            $data['users'] = $users;
            // $data['links'] = $links;
            return view('admin.view_users', $data);
        }
    }

    function getEntriesPerPage()
    {
        $total_item =Users::total_data();
        return response()->json([
            'status' => 'success',
            'total' => $total_item
        ]);
    }
    public function change_status(Request $request)
    {
        $user_id = $request->input('user_id');
        $status = $request->input('status');

        if (!$user_id || !in_array($status, ['0', '1'], true)) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid data'
            ]);
        }

        $updated = Users::where('id',$user_id)->update(['status'=>$status]);

        return response()->json([
            'success' => $updated ? true : false
        ]);
    }
}

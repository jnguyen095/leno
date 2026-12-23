<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class User_model extends CI_Model
{
    protected $table = 'users';

    public function get_all($role = NULL, $status = NULL, $keyword = NULL)
    {
        if ($role)
        {
            $this->db->where('role', $role);
        }
        if ($status)
        {
            $this->db->where('status', $status);
        }
        if ($keyword)
        {
            $this->db->group_start()
                ->like('username', $keyword)
                ->or_like('fullname', $keyword)
            ->group_end();
        }

        return $this->db->order_by('fullname', 'ASC')->get($this->table)->result_array();
    }

    public function get_by_roles($roles)
    {
        return $this->db->where_in('role', $roles)->order_by('fullname', 'ASC')->get($this->table)->result_array();
    }

    /**
     * Danh sách nhân viên cho màn lương của 1 tháng ($period 'YYYY-MM') —
     * khác get_all(): nhân viên đã nghỉ việc (status=INACTIVE) vẫn hiện ra
     * cho tháng họ còn làm việc (dựa vào end_date, hoặc updated_at nếu
     * không có end_date — thời điểm tài khoản bị vô hiệu hóa), chỉ biến
     * mất kể từ tháng SAU tháng họ nghỉ, để vẫn tính/chi được lương tháng
     * cuối của họ.
     * Ngược lại, nhân viên mới chỉ hiện từ tháng bắt đầu làm (start_date, hoặc
     * ngày tạo tài khoản nếu chưa nhập ngày bắt đầu) — không hiện ở các tháng
     * trước đó. Ai đã có bảng lương của tháng đó (payroll_records) thì luôn hiện.
     */
    public function get_for_payroll($period, $role = NULL, $keyword = NULL)
    {
        $period_start = $period.'-01';
        $period_end = date('Y-m-t', strtotime($period_start));

        $this->db->group_start()
            ->where('COALESCE(start_date, DATE(created_at)) <=', $period_end)
            ->or_where('COALESCE(start_date, created_at) IS NULL', NULL, FALSE)
            ->or_where('id IN (SELECT user_id FROM payroll_records WHERE period = '.$this->db->escape($period).')', NULL, FALSE)
        ->group_end();

        $this->db->group_start()
            ->where('status', 'ACTIVE')
            ->or_group_start()
                ->where('status', 'INACTIVE')
                ->group_start()
                    ->where('end_date >=', $period_start)
                    ->or_group_start()
                        ->where('end_date', NULL)
                        ->where('updated_at >=', $period_start)
                    ->group_end()
                ->group_end()
            ->group_end()
        ->group_end();

        if ($role)
        {
            $this->db->where('role', $role);
        }
        if ($keyword)
        {
            $this->db->group_start()
                ->like('username', $keyword)
                ->or_like('fullname', $keyword)
            ->group_end();
        }

        return $this->db->order_by('fullname', 'ASC')->get($this->table)->result_array();
    }

    /**
     * Cùng quy tắc với get_for_payroll() nhưng xét 1 nhân viên đã tải sẵn:
     * người này có nằm trong bảng lương của tháng $period không. Sửa điều
     * kiện ở 1 trong 2 hàm thì phải sửa cả hàm kia.
     */
    public function is_on_payroll($user, $period, $has_record = FALSE)
    {
        $period_start = $period.'-01';
        $period_end = date('Y-m-t', strtotime($period_start));

        $started = $user['start_date'] ?: ($user['created_at'] ? substr($user['created_at'], 0, 10) : NULL);
        if ($started && $started > $period_end && ! $has_record)
        {
            return FALSE;
        }

        if ($user['status'] === 'ACTIVE')
        {
            return TRUE;
        }
        $ended = $user['end_date'] ?: ($user['updated_at'] ? substr($user['updated_at'], 0, 10) : NULL);
        return $ended !== NULL && $ended >= $period_start;
    }

    public function get_by_id($id)
    {
        return $this->db->where('id', $id)->get($this->table)->row_array();
    }

    public function get_by_username($username)
    {
        return $this->db->where('username', $username)->get($this->table)->row_array();
    }

    public function verify_login($username, $password)
    {
        $user = $this->get_by_username($username);

        if ( ! $user || $user['status'] !== 'ACTIVE')
        {
            return FALSE;
        }

        return password_verify($password, $user['password']) ? $user : FALSE;
    }

    public function create($data)
    {
        $data['password'] = password_hash($data['password'], PASSWORD_DEFAULT);
        $data['created_at'] = date('Y-m-d H:i:s');
        $data['updated_at'] = date('Y-m-d H:i:s');
        $this->db->insert($this->table, $data);
        return $this->db->insert_id();
    }

    public function update($id, $data)
    {
        if ( ! empty($data['password']))
        {
            $data['password'] = password_hash($data['password'], PASSWORD_DEFAULT);
        }
        else
        {
            unset($data['password']);
        }
        $data['updated_at'] = date('Y-m-d H:i:s');
        return $this->db->where('id', $id)->update($this->table, $data);
    }

    public function delete($id)
    {
        return $this->db->where('id', $id)->update($this->table, array('status' => 'INACTIVE', 'updated_at' => date('Y-m-d H:i:s')));
    }

    public function username_exists($username, $except_id = NULL)
    {
        $this->db->where('username', $username);
        if ($except_id)
        {
            $this->db->where('id !=', $except_id);
        }
        return $this->db->get($this->table)->num_rows() > 0;
    }
}

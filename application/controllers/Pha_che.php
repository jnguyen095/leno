<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Xem công thức pha chế cho nhân viên bar/bếp — CHỈ Thành phần, Định lượng,
 * Cách làm, KHÔNG có giá/cost (khác Recipes.php, màn ADMIN quản lý cost).
 * Không đặt $allowed_roles tĩnh — controller này được đăng ký trong
 * menu_items (menu_key 'pha_che', xem [[066_add_pha_che_menu_item]]) nên RBAC
 * động là thẩm quyền DUY NHẤT: mặc định chỉ ADMIN, admin tự cấp thêm cho vai
 * trò khác qua /menu-permissions — xem MY_Controller.
 */
class Pha_che extends MY_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model(array('Recipe_model', 'Recipe_ingredient_model'));
    }

    /**
     * Danh sách công thức đang hoạt động, dạng thẻ (card) — dễ chạm trên điện thoại.
     * Tìm kiếm + lọc (Đồ uống / Sơ chế) chạy ngay trên trình duyệt; ?q= vẫn dùng được (link cũ, không có JS).
     */
    public function index()
    {
        $keyword = trim((string) $this->input->get('q'));
        $recipes = $this->_active_recipes();
        $stats = $this->_stats();

        foreach ($recipes as &$r)
        {
            $s = isset($stats[$r['id']]) ? $stats[$r['id']] : array('ingredients' => 0, 'used_in' => 0);
            $r['ingredient_count'] = $s['ingredients'];
            // Sơ chế: công thức đang được dùng làm thành phần của công thức khác (cốt cà phê, trân châu...).
            $r['is_prep'] = $s['used_in'] > 0;
            $r['step_count'] = count($this->_steps($r['instructions']));
        }
        unset($r);

        $data = array(
            'page_title'   => 'Pha chế',
            'current_user' => $this->current_user,
            'recipes'      => $recipes,
            'keyword'      => $keyword,
        );
        $this->load->view('layout/header', $data);
        $this->load->view('pha_che/index', $data);
        $this->load->view('layout/footer');
    }

    /**
     * Chi tiết 1 công thức — thành phần + định lượng (nhân theo mẻ ở client
     * bằng JS, không cần round-trip server) + cách làm. Cố tình không select
     * bất kỳ trường cost nào ra view.
     */
    public function view($id)
    {
        $recipe = $this->Recipe_model->get_by_id($id);
        if ( ! $recipe || $recipe['status'] !== 'ACTIVE')
        {
            show_404();
        }

        // Công thức trước / sau theo thứ tự danh sách — chuyển nhanh khi pha nhiều món liền.
        $all = $this->_active_recipes();
        $ids = array_column($all, 'id');
        $pos = array_search($recipe['id'], $ids);
        $prev = $pos !== FALSE && $pos > 0 ? $all[$pos - 1] : NULL;
        $next = $pos !== FALSE && $pos < count($all) - 1 ? $all[$pos + 1] : NULL;

        // Chỉ lấy tên / đơn vị / định lượng — không đưa giá vốn ra view.
        $ingredients = array_map(function($i)
        {
            return array_intersect_key($i, array_flip(array('item_name', 'unit_label', 'quantity', 'source_recipe_id')));
        }, $this->Recipe_ingredient_model->get_by_recipe($id));

        $data = array(
            'page_title'   => 'Pha chế — '.$recipe['name'],
            'current_user' => $this->current_user,
            'recipe'       => $recipe,
            'ingredients'  => $ingredients,
            'steps'        => $this->_steps($recipe['instructions']),
            'prev'         => $prev,
            'next'         => $next,
            'position'     => $pos !== FALSE ? $pos + 1 : NULL,
            'total'        => count($all),
        );
        $this->load->view('layout/header', $data);
        $this->load->view('pha_che/view', $data);
        $this->load->view('layout/footer');
    }

    private function _active_recipes()
    {
        return array_values(array_filter($this->Recipe_model->get_all(), function($r)
        {
            return $r['status'] === 'ACTIVE';
        }));
    }

    /** Mỗi dòng không trống của "Cách làm" là 1 bước. */
    private function _steps($instructions)
    {
        return $instructions ? array_values(array_filter(array_map('trim', explode("\n", $instructions)))) : array();
    }

    /** [recipe_id => [ingredients => số thành phần, used_in => số công thức khác đang dùng nó]] — 2 truy vấn cho cả danh sách. */
    private function _stats()
    {
        $out = array();
        foreach ($this->db->select('recipe_id, COUNT(*) n')->group_by('recipe_id')->get('recipe_ingredients')->result_array() as $r)
        {
            $out[$r['recipe_id']]['ingredients'] = (int) $r['n'];
        }
        foreach ($this->db->select('source_recipe_id, COUNT(DISTINCT recipe_id) n')->where('source_recipe_id IS NOT NULL', NULL, FALSE)
                     ->group_by('source_recipe_id')->get('recipe_ingredients')->result_array() as $r)
        {
            $out[$r['source_recipe_id']]['used_in'] = (int) $r['n'];
        }
        foreach ($out as &$s) $s += array('ingredients' => 0, 'used_in' => 0);
        return $out;
    }
}

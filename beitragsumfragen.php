<?php
/**
 * Plugin Name: MWonline Beitragsumfragen
 * Description: Fügt Umfragen unter Beiträgen hinzu, verwaltet Frage-Sets, mit Archivierung, Reset-Funktion und Paginierung im Dashboard.
 * Version: 1.0.0
 * Author: Dennis Belozerkowez
 * Author URI: dennis101.de
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly
}

class MW_Online_Polls {

    private $option_sets = 'mw_poll_sets';
    private $meta_key_selection = '_mw_poll_selection';
    private $meta_key_data = '_mw_poll_data';
    private $cookie_name = 'mw_poll_voted_';

    public function __construct() {
        // Admin Menu & Pages
        add_action( 'admin_menu', [ $this, 'register_admin_menu' ] );
        add_action( 'admin_init', [ $this, 'handle_admin_actions' ] );

        // Meta Box
        add_action( 'add_meta_boxes', [ $this, 'add_poll_meta_box' ] );
        add_action( 'save_post', [ $this, 'save_poll_meta_box' ] );

        // Frontend
        add_filter( 'the_content', [ $this, 'append_poll_to_content' ] );
        add_action( 'wp_enqueue_scripts', [ $this, 'enqueue_frontend_assets' ] );
        
        // AJAX Handling
        add_action( 'wp_ajax_mw_poll_submit_vote', [ $this, 'handle_ajax_vote' ] );
        add_action( 'wp_ajax_nopriv_mw_poll_submit_vote', [ $this, 'handle_ajax_vote' ] );
        // Link zu den Einstellungen auf der Plugin-Seite
        add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), [ $this, 'add_plugin_action_links' ] );
    }

    /* -------------------------------------------------------------------------- */
    /*                               HELPER                                       */
    /* -------------------------------------------------------------------------- */

    /**
     * Ermittelt das aktive Frage-Set für einen bestimmten Beitrag.
     */
    private function get_active_set( $post_id ) {
        $selection = get_post_meta( $post_id, $this->meta_key_selection, true );
        
        // Explizit deaktiviert
        if ( $selection === 'none' ) {
            return null;
        }

        $sets = get_option( $this->option_sets, [] );
        
        // Spezifisches Set gewählt
        if ( $selection && isset( $sets[$selection] ) ) {
            return $sets[$selection];
        }
        
        // Standard suchen
        foreach ( $sets as $set ) {
            if ( isset($set['is_default']) && $set['is_default'] ) {
                return $set;
            }
        }
        
        return null;
    }

    /* -------------------------------------------------------------------------- */
    /*                               ADMIN BEREICH                                */
    /* -------------------------------------------------------------------------- */

    public function register_admin_menu() {
        add_menu_page(
            'Beitragsumfragen',
            'Umfragen',
            'manage_options',
            'mw-poll-settings',
            [ $this, 'render_admin_page' ],
            'dashicons-chart-bar',
            25
        );
    }

    public function handle_admin_actions() {
        if ( ! isset( $_POST['mw_poll_action'] ) || ! current_user_can( 'manage_options' ) ) {
            return;
        }

        check_admin_referer( 'mw_poll_admin_action', 'mw_poll_nonce' );

        $sets = get_option( $this->option_sets, [] );

        // --- ACTION: SET SPEICHERN ---
        if ( $_POST['mw_poll_action'] === 'save_set' ) {
            $set_id = ! empty( $_POST['set_id'] ) ? sanitize_text_field( $_POST['set_id'] ) : uniqid( 'set_' );
            $answers = array_map( 'sanitize_text_field', explode( ',', $_POST['answers'] ) );
            
            $new_set = [
                'id' => $set_id,
                'name' => sanitize_text_field( $_POST['name'] ),
                'question' => sanitize_text_field( $_POST['question'] ),
                'answers' => $answers,
                'comment_field' => isset( $_POST['comment_field'] ) ? true : false,
                'comment_link' => isset( $_POST['comment_link'] ) ? true : false,
                'comment_link_text' => ! empty( $_POST['comment_link_text'] ) ? sanitize_text_field( $_POST['comment_link_text'] ) : 'Optional: Ein Kommentar schreiben',
                'is_default' => isset( $_POST['is_default'] ) ? true : false,
            ];

            // Wenn dieses Set default ist, andere defaults entfernen
            if ( $new_set['is_default'] ) {
                foreach ( $sets as &$s ) { $s['is_default'] = false; }
            }

            $sets[ $set_id ] = $new_set;
            update_option( $this->option_sets, $sets );
            
            wp_redirect( add_query_arg( 'tab', 'sets', menu_page_url( 'mw-poll-settings', false ) ) );
            exit;
        }

        // --- ACTION: SET LÖSCHEN ---
        if ( $_POST['mw_poll_action'] === 'delete_set' && isset( $_POST['set_id'] ) ) {
            unset( $sets[ $_POST['set_id'] ] );
            update_option( $this->option_sets, $sets );
            
            wp_redirect( add_query_arg( 'tab', 'sets', menu_page_url( 'mw-poll-settings', false ) ) );
            exit;
        }

        // --- ACTION: ERGEBNISSE RESETTEN (LÖSCHEN) ---
        if ( $_POST['mw_poll_action'] === 'reset_post' && isset( $_POST['post_id'] ) ) {
            $pid = intval( $_POST['post_id'] );
            delete_post_meta( $pid, $this->meta_key_data );
            
            // Umleitung zur gleichen Seite (Paginierung erhalten wäre nice, aber Reset auf Seite 1 ist sicherer)
            wp_redirect( add_query_arg( 'tab', 'stats', menu_page_url( 'mw-poll-settings', false ) ) );
            exit;
        }
    }

    public function render_admin_page() {
        $active_tab = isset( $_GET['tab'] ) ? $_GET['tab'] : 'sets';
        ?>
        <div class="wrap">
            <h1>MWonline Beitragsumfragen</h1>
            <nav class="nav-tab-wrapper">
                <a href="?page=mw-poll-settings&tab=sets" class="nav-tab <?php echo $active_tab == 'sets' ? 'nav-tab-active' : ''; ?>">Frage-Sets</a>
                <a href="?page=mw-poll-settings&tab=stats" class="nav-tab <?php echo $active_tab == 'stats' ? 'nav-tab-active' : ''; ?>">Auswertung / Dashboard</a>
            </nav>

            <?php
            if ( $active_tab === 'sets' ) {
                $this->render_sets_tab();
            } else {
                $this->render_stats_tab();
            }
            ?>
        </div>
        <?php
    }

    private function render_sets_tab() {
        $sets = get_option( $this->option_sets, [] );
        $editing_set = null;
        if( isset($_GET['edit']) && isset($sets[$_GET['edit']]) ) {
            $editing_set = $sets[$_GET['edit']];
        }
        ?>
        <div style="display: flex; gap: 20px; margin-top: 20px;">
            <!-- Formular -->
            <div style="flex: 1; background: #fff; padding: 20px; box-shadow: 0 1px 1px rgba(0,0,0,.04);">
                <h3><?php echo $editing_set ? 'Set bearbeiten' : 'Neues Set erstellen'; ?></h3>
                <form method="post" action="">
                    <?php wp_nonce_field( 'mw_poll_admin_action', 'mw_poll_nonce' ); ?>
                    <input type="hidden" name="mw_poll_action" value="save_set">
                    <?php if($editing_set): ?>
                        <input type="hidden" name="set_id" value="<?php echo esc_attr($editing_set['id']); ?>">
                    <?php endif; ?>

                    <table class="form-table">
                        <tr>
                            <th>Bezeichnung (Intern)</th>
                            <td><input type="text" name="name" class="regular-text" required value="<?php echo $editing_set ? esc_attr($editing_set['name']) : ''; ?>"></td>
                        </tr>
                        <tr>
                            <th>Frage (Frontend)</th>
                            <td><input type="text" name="question" class="regular-text" required value="<?php echo $editing_set ? esc_attr($editing_set['question']) : ''; ?>"></td>
                        </tr>
                        <tr>
                            <th>Antworten (Kommagetrennt)</th>
                            <td>
                                <input type="text" name="answers" class="large-text" placeholder="Gut, Mittel, Schlecht" required value="<?php echo $editing_set ? esc_attr(implode(',', $editing_set['answers'])) : 'Gut, Mittel, Schlecht'; ?>">
                                <p class="description">Bsp: Gut, Mittel, Schlecht</p>
                            </td>
                        </tr>
                        <tr>
                            <th>Optionen</th>
                            <td>
                                <label><input type="checkbox" name="comment_field" <?php checked( $editing_set && $editing_set['comment_field'] ); ?>> Freitext-Rückmeldung anzeigen</label>
                                <p class="description" style="margin: 2px 0 10px 0;">Nur im Dashboard sichtbar – nicht öffentlich wie WordPress-Kommentare.</p>
                                <label><input type="checkbox" name="comment_link" <?php checked( $editing_set && !empty($editing_set['comment_link']) ); ?>> Link zur WordPress-Kommentarfunktion anzeigen</label><br>
                                <label style="display:block; margin-top: 6px;">Link-Text:</label>
                                <input type="text" name="comment_link_text" class="regular-text" style="margin-top: 4px;" placeholder="Optional: Ein Kommentar schreiben" value="<?php echo esc_attr( $editing_set && !empty($editing_set['comment_link_text']) ? $editing_set['comment_link_text'] : 'Optional: Ein Kommentar schreiben' ); ?>">
                                <p class="description">Erscheint nach der Abstimmung unter den Ergebnissen.</p>
                                <label style="display:block; margin-top: 10px;"><input type="checkbox" name="is_default" <?php checked( $editing_set && $editing_set['is_default'] ); ?>> Als Globaler Standard</label>
                            </td>
                        </tr>
                    </table>
                    <?php submit_button( $editing_set ? 'Änderungen speichern' : 'Set erstellen' ); ?>
                    <?php if($editing_set): ?>
                        <a href="?page=mw-poll-settings&tab=sets" class="button">Abbrechen</a>
                    <?php endif; ?>
                </form>
            </div>

            <!-- Liste -->
            <div style="flex: 1;">
                <h3>Vorhandene Sets</h3>
                <table class="wp-list-table widefat fixed striped">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Frage</th>
                            <th>Standard</th>
                            <th>Aktionen</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(empty($sets)): ?>
                            <tr><td colspan="4">Keine Sets vorhanden.</td></tr>
                        <?php else: ?>
                            <?php foreach($sets as $id => $set): ?>
                                <tr>
                                    <td><?php echo esc_html($set['name']); ?></td>
                                    <td><?php echo esc_html($set['question']); ?></td>
                                    <td><?php echo $set['is_default'] ? '✅' : ''; ?></td>
                                    <td>
                                        <a href="?page=mw-poll-settings&tab=sets&edit=<?php echo $id; ?>" class="button button-small">Bearbeiten</a>
                                        <form method="post" style="display:inline;" onsubmit="return confirm('Wirklich löschen?');">
                                            <?php wp_nonce_field( 'mw_poll_admin_action', 'mw_poll_nonce' ); ?>
                                            <input type="hidden" name="mw_poll_action" value="delete_set">
                                            <input type="hidden" name="set_id" value="<?php echo $id; ?>">
                                            <button type="submit" class="button button-small button-link-delete">Löschen</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php
    }

    private function render_stats_tab() {
        // Paginierung vorbereiten
        $paged = isset( $_GET['paged'] ) ? max( 1, intval( $_GET['paged'] ) ) : 1;
        $per_page = 20;

        // Query args
        $args = [
            'post_type'      => 'post',
            'posts_per_page' => $per_page,
            'paged'          => $paged,
            'meta_query'     => [
                [
                    'key'     => $this->meta_key_data,
                    'compare' => 'EXISTS'
                ]
            ]
        ];
        $query = new WP_Query($args);
        
        // Gesamtanzahl für Info
        $total_posts = $query->found_posts;
        ?>
        <h3>Alle Auswertungen (<?php echo $total_posts; ?> Beiträge gefunden)</h3>
        
        <!-- Obere Pagination (optional, aber hilfreich bei vielen Seiten) -->
        <?php if ( $query->max_num_pages > 1 ): ?>
            <div class="tablenav top">
                <div class="tablenav-pages">
                    <span class="displaying-num"><?php echo $total_posts; ?> Einträge</span>
                    <?php
                    echo paginate_links( [
                        'base'    => add_query_arg( 'paged', '%#%' ),
                        'format'  => '',
                        'current' => $paged,
                        'total'   => $query->max_num_pages,
                        'prev_text' => '&laquo;',
                        'next_text' => '&raquo;'
                    ] );
                    ?>
                </div>
            </div>
        <?php endif; ?>

        <table class="wp-list-table widefat fixed striped">
            <thead>
                <tr>
                    <th width="20%">Beitrag</th>
                    <th width="10%">Stimmen</th>
                    <th width="30%">Verteilung</th>
                    <th width="30%">Rückmeldungen</th>
                    <th width="10%">Aktionen</th>
                </tr>
            </thead>
            <tbody>
                <?php if(!$query->have_posts()): ?>
                    <tr><td colspan="5">Keine Abstimmungen vorhanden.</td></tr>
                <?php else: while($query->have_posts()): $query->the_post(); 
                    $post_id = get_the_ID();
                    $data = get_post_meta( $post_id, $this->meta_key_data, true );
                    if(!$data) continue;
                    
                    $votes = isset($data['votes']) ? $data['votes'] : [];
                    $total_votes = array_sum($votes);
                    $comments = isset($data['comments']) ? $data['comments'] : [];

                    // Aktives Set ermitteln um Legacy zu markieren
                    $active_set = $this->get_active_set( $post_id );
                    $current_answers = $active_set ? array_map('trim', $active_set['answers']) : [];
                    ?>
                    <tr>
                        <td>
                            <a href="<?php the_permalink(); ?>" target="_blank"><strong><?php the_title(); ?></strong></a><br>
                            <small style="color:#999;">ID: <?php echo $post_id; ?></small>
                        </td>
                        <td><strong><?php echo $total_votes; ?></strong></td>
                        <td>
                            <?php 
                            if($votes):
                                // Sortieren für Übersichtlichkeit
                                arsort($votes);
                                foreach($votes as $ans => $count): 
                                    $percent = $total_votes > 0 ? round(($count / $total_votes) * 100) : 0;
                                    
                                    // Check ob Antwort noch im aktuellen Set ist
                                    $is_legacy = !empty($current_answers) && !in_array($ans, $current_answers);
                                    
                                    $style = $is_legacy ? 'color: #aaa; font-style: italic;' : 'font-weight:bold;';
                                    $suffix = $is_legacy ? ' (archiviert)' : '';
                                    
                                    echo '<div style="' . $style . '">' . esc_html($ans) . $suffix . ': ' . $count . ' (' . $percent . '%)</div>';
                                endforeach; 
                            else:
                                echo '-';
                            endif;
                            ?>
                        </td>
                        <td>
                            <?php 
                            if($comments):
                                echo '<div style="max-height: 100px; overflow-y:auto; font-size:11px;">';
                                foreach($comments as $c):
                                    echo '<em>' . esc_html($c['date']) . ':</em> ' . esc_html($c['text']) . '<br><br>';
                                endforeach;
                                echo '</div>';
                            else:
                                echo '<span style="color:#ccc;">Keine Rückmeldungen</span>';
                            endif;
                            ?>
                        </td>
                        <td>
                            <form method="post" onsubmit="return confirm('Achtung: Alle Abstimmungen und Kommentare für diesen Beitrag werden unwiderruflich gelöscht. Fortfahren?');">
                                <?php wp_nonce_field( 'mw_poll_admin_action', 'mw_poll_nonce' ); ?>
                                <input type="hidden" name="mw_poll_action" value="reset_post">
                                <input type="hidden" name="post_id" value="<?php echo $post_id; ?>">
                                <button type="submit" class="button button-small button-link-delete">Alle Daten löschen</button>
                            </form>
                        </td>
                    </tr>
                <?php endwhile; wp_reset_postdata(); endif; ?>
            </tbody>
        </table>

        <!-- Untere Pagination -->
        <?php if ( $query->max_num_pages > 1 ): ?>
            <div class="tablenav bottom">
                <div class="tablenav-pages">
                    <?php
                    echo paginate_links( [
                        'base'    => add_query_arg( 'paged', '%#%' ),
                        'format'  => '',
                        'current' => $paged,
                        'total'   => $query->max_num_pages,
                        'prev_text' => '&laquo;',
                        'next_text' => '&raquo;'
                    ] );
                    ?>
                </div>
            </div>
        <?php endif; ?>

        <?php
    }

    /* -------------------------------------------------------------------------- */
    /*                                META BOX                                    */
    /* -------------------------------------------------------------------------- */

    public function add_poll_meta_box() {
        add_meta_box( 'mw_poll_box', 'Beitragsumfrage Einstellungen', [ $this, 'render_meta_box' ], 'post', 'side' );
    }

    public function render_meta_box( $post ) {
        $current_val = get_post_meta( $post->ID, $this->meta_key_selection, true );
        $sets = get_option( $this->option_sets, [] );
        ?>
        <select name="mw_poll_selection" style="width:100%;">
            <option value="default" <?php selected( $current_val, 'default' ); ?>>Globaler Standard</option>
            <option value="none" <?php selected( $current_val, 'none' ); ?>>Keine Umfrage</option>
            <optgroup label="Spezifisches Set">
                <?php foreach($sets as $id => $set): ?>
                    <option value="<?php echo esc_attr($id); ?>" <?php selected( $current_val, $id ); ?>>
                        <?php echo esc_html($set['name']); ?>
                    </option>
                <?php endforeach; ?>
            </optgroup>
        </select>
        <p class="description">Wählen Sie, welche Umfrage unter diesem Beitrag erscheinen soll.</p>
        <?php
    }

    public function save_poll_meta_box( $post_id ) {
        if ( isset( $_POST['mw_poll_selection'] ) ) {
            update_post_meta( $post_id, $this->meta_key_selection, sanitize_text_field( $_POST['mw_poll_selection'] ) );
        }
    }

    /* -------------------------------------------------------------------------- */
    /*                                FRONTEND                                    */
    /* -------------------------------------------------------------------------- */

    public function enqueue_frontend_assets() {
        if ( is_single() && 'post' === get_post_type() ) {
            wp_enqueue_script( 'jquery' ); 

            $css = "
            .mw-poll-container { background: #f9f9f9; border: 1px solid #ddd; padding: 20px; margin-top: 30px; border-radius: 5px; }
            .mw-poll-title { font-size: 1.2em; font-weight: bold; margin-bottom: 15px; }
            .mw-poll-buttons { display: flex; gap: 10px; flex-wrap: wrap; margin-bottom: 15px; }
            .mw-poll-btn { padding: 10px 15px; background: #0073aa; color: #fff; border: none; cursor: pointer; border-radius: 3px; transition: background 0.3s; }
            .mw-poll-btn:hover { background: #005177; }
            .mw-poll-comment { width: 100%; margin-bottom: 10px; padding: 8px; border: 1px solid #ccc; border-radius: 3px; }
            .mw-poll-results .bar-container { background: #eee; height: 10px; border-radius: 5px; overflow: hidden; margin-top: 5px; margin-bottom: 15px; }
            .mw-poll-results .bar { background: #0073aa; height: 100%; }
            .mw-poll-msg { margin-top: 10px; font-weight: bold; color: #0073aa; }
            .mw-poll-admin-note { font-size: 0.8em; color: #d63638; display: block; margin-bottom: 10px; font-style: italic; }
            
            /* Legacy Styles */
            .mw-poll-legacy-section { margin-top: 25px; padding-top: 15px; border-top: 1px dashed #ccc; opacity: 0.9; }
            .mw-poll-legacy-group { margin-bottom: 15px; }
            .mw-poll-legacy-question { font-size: 0.9em; font-weight: bold; color: #666; margin-bottom: 5px; font-style: italic; }
            .mw-poll-legacy-item { color: #888; font-size: 0.9em; margin-bottom: 4px; display: flex; align-items: center; justify-content: space-between; }
            .mw-poll-comment-link { display: inline-block; margin-top: 15px; color: #0073aa; text-decoration: none; font-size: 0.95em; }
            .mw-poll-comment-link:hover { text-decoration: underline; color: #005177; }
            ";
            wp_add_inline_style( 'wp-block-library', $css ); 
        }
    }

    public function append_poll_to_content( $content ) {
        if ( ! is_single() || 'post' !== get_post_type() ) {
            return $content;
        }

        $post_id = get_the_ID();
        
        // Aktives Set ermitteln
        $target_set = $this->get_active_set( $post_id );

        // Falls explizit "Keine Umfrage" oder kein Set gefunden
        $selection = get_post_meta( $post_id, $this->meta_key_selection, true );
        if ( $selection === 'none' || ! $target_set ) {
            return $content;
        }

        // Cookie & Admin Check
        $has_voted = isset( $_COOKIE[ $this->cookie_name . $post_id ] );
        $is_admin = current_user_can( 'manage_options' );

        ob_start();
        ?>
        <div class="mw-poll-container" id="mw-poll-<?php echo $post_id; ?>">
            
            <?php if ( $has_voted || $is_admin ): ?>
                
                <?php if ( $is_admin && ! $has_voted ): ?>
                    <span class="mw-poll-admin-note">Admin-Ansicht: Vorschau der aktuellen Ergebnisse.</span>
                <?php endif; ?>

                <?php echo $this->get_results_html( $post_id, $target_set ); ?>
            
            <?php else: ?>
                <!-- FRAGE TITEL -->
                <div class="mw-poll-title"><?php echo esc_html( $target_set['question'] ); ?></div>

                <form class="mw-poll-form" data-post-id="<?php echo $post_id; ?>">
                    <?php if ( ! empty( $target_set['comment_field'] ) ): ?>
                        <textarea name="comment" class="mw-poll-comment" placeholder="Optional: Ihre Rückmeldung..." rows="2"></textarea>
                    <?php endif; ?>
                    
                    <div class="mw-poll-buttons">
                        <?php foreach ( $target_set['answers'] as $answer ): ?>
                            <button type="button" class="mw-poll-btn" data-value="<?php echo esc_attr( trim( $answer ) ); ?>">
                                <?php echo esc_html( trim( $answer ) ); ?>
                            </button>
                        <?php endforeach; ?>
                    </div>
                    <div class="mw-poll-msg"></div>
                </form>
            <?php endif; ?>
        </div>
        <script>
        jQuery(document).ready(function($) {
            $('.mw-poll-btn').on('click', function(e) {
                e.preventDefault();
                var btn = $(this);
                var form = btn.closest('.mw-poll-form');
                var container = form.closest('.mw-poll-container');
                var answer = btn.data('value');
                var comment = form.find('textarea[name="comment"]').val();
                var postId = form.data('post-id');

                btn.prop('disabled', true).css('opacity', 0.5);

                $.ajax({
                    url: '<?php echo admin_url( 'admin-ajax.php' ); ?>',
                    type: 'POST',
                    data: {
                        action: 'mw_poll_submit_vote',
                        post_id: postId,
                        answer: answer,
                        comment: comment,
                        nonce: '<?php echo wp_create_nonce( 'mw_poll_vote_nonce' ); ?>'
                    },
                    success: function(response) {
                        if(response.success) {
                            container.html(response.data.html);
                        } else {
                            form.find('.mw-poll-msg').text('Fehler: ' + response.data);
                            btn.prop('disabled', false).css('opacity', 1);
                        }
                    }
                });
            });
        });
        </script>
        <?php
        $poll_html = ob_get_clean();

        return $content . $poll_html;
    }

    /* -------------------------------------------------------------------------- */
    /*                                AJAX & LOGIC                                */
    /* -------------------------------------------------------------------------- */

    public function handle_ajax_vote() {
        check_ajax_referer( 'mw_poll_vote_nonce', 'nonce' );

        $post_id = intval( $_POST['post_id'] );
        $answer = sanitize_text_field( $_POST['answer'] );
        $comment = isset($_POST['comment']) ? sanitize_textarea_field( $_POST['comment'] ) : '';

        // Spam Check
        if ( isset( $_COOKIE[ $this->cookie_name . $post_id ] ) ) {
            wp_send_json_error( 'Sie haben bereits abgestimmt.' );
        }

        $data = get_post_meta( $post_id, $this->meta_key_data, true );
        if ( ! is_array( $data ) ) {
            $data = [ 'votes' => [], 'comments' => [], 'q_mapping' => [] ];
        }

        // 1. Vote zählen
        if ( ! isset( $data['votes'][ $answer ] ) ) {
            $data['votes'][ $answer ] = 0;
        }
        $data['votes'][ $answer ]++;

        // 2. Frage-Snapshot speichern
        $active_set = $this->get_active_set( $post_id );
        if ( $active_set ) {
            $data['q_mapping'][ $answer ] = $active_set['question'];
        }

        // 3. Kommentar speichern
        if ( ! empty( $comment ) ) {
            $data['comments'][] = [
                'text' => $comment,
                'date' => current_time( 'mysql' )
            ];
        }

        update_post_meta( $post_id, $this->meta_key_data, $data );

        // Cookie setzen (30 Tage)
        setcookie( $this->cookie_name . $post_id, '1', time() + (86400 * 30), COOKIEPATH, COOKIE_DOMAIN );

        // Resultat HTML generieren
        $html = $this->get_results_html( $post_id, $active_set, $data );

        wp_send_json_success( [ 'html' => $html ] );
    }

    private function get_results_html( $post_id, $set = null, $data = null ) {
        if ( ! $data ) {
            $data = get_post_meta( $post_id, $this->meta_key_data, true );
        }
        
        $votes = isset( $data['votes'] ) ? $data['votes'] : [];
        $q_mapping = isset( $data['q_mapping'] ) ? $data['q_mapping'] : [];
        $total = array_sum( $votes );

        $active_votes = [];
        $legacy_votes = $votes; 

        // 1. Aktive Antworten filtern
        if ( $set && isset( $set['answers'] ) ) {
            foreach ( $set['answers'] as $a ) {
                $key = trim( $a );
                $count = isset( $votes[$key] ) ? $votes[$key] : 0;
                $active_votes[$key] = $count;
                // Wenn Antwort im aktiven Set ist, aus Legacy entfernen
                if ( isset( $legacy_votes[$key] ) ) {
                    unset( $legacy_votes[$key] );
                }
            }
        } else {
            // Fallback (z.B. wenn Set gelöscht)
            arsort( $votes );
            $active_votes = $votes;
            $legacy_votes = [];
        }

        // 2. Legacy Antworten gruppieren nach ihrer ursprünglichen Frage
        $legacy_grouped = [];
        foreach ( $legacy_votes as $ans => $count ) {
            $original_question = isset( $q_mapping[$ans] ) ? $q_mapping[$ans] : 'Archivierte Frage (Unbekannt)';
            
            if ( ! isset( $legacy_grouped[$original_question] ) ) {
                $legacy_grouped[$original_question] = [];
            }
            $legacy_grouped[$original_question][$ans] = $count;
        }

        ob_start();
        ?>
        <div class="mw-poll-results">
            
            <?php 
            // TITEL ANZEIGEN
            if($set): 
            ?>
                <div class="mw-poll-title"><?php echo esc_html( $set['question'] ); ?></div>
            <?php endif; ?>

            <?php if(!$set): ?><p>Danke für Ihre Stimme!</p><?php endif; ?>
            
            <!-- Aktuell -->
            <?php if ( empty( $votes ) ): ?>
                <p>Noch keine Stimmen abgegeben.</p>
            <?php else: ?>
                <?php foreach ( $active_votes as $label => $count ): 
                    $percent = $total > 0 ? round(($count / $total) * 100) : 0;
                ?>
                    <div class="result-item">
                        <span><?php echo esc_html( $label ); ?> (<?php echo $count; ?>)</span>
                        <div class="bar-container">
                            <div class="bar" style="width: <?php echo esc_attr( $percent ); ?>%;"></div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>

            <!-- Link zur WordPress-Kommentarfunktion -->
            <?php if ( $set && ! empty( $set['comment_link'] ) ): 
                $link_text = ! empty( $set['comment_link_text'] ) ? $set['comment_link_text'] : 'Optional: Ein Kommentar schreiben';
            ?>
                <a class="mw-poll-comment-link" href="<?php echo esc_url( get_permalink( $post_id ) ); ?>#respond">&#128172; <?php echo esc_html( $link_text ); ?></a>
            <?php endif; ?>

            <!-- Legacy Gruppiert -->
            <?php if ( ! empty( $legacy_grouped ) ): ?>
                <div class="mw-poll-legacy-section">
                    <?php foreach ( $legacy_grouped as $question_text => $answers ): ?>
                        <div class="mw-poll-legacy-group">
                            <div class="mw-poll-legacy-question">Ehemals: "<?php echo esc_html( $question_text ); ?>"</div>
                            <?php foreach ( $answers as $ans => $cnt ): ?>
                                <div class="mw-poll-legacy-item">
                                    <span><?php echo esc_html( $ans ); ?></span>
                                    <strong><?php echo $cnt; ?></strong>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
        <?php
        return ob_get_clean();
    }
public function add_plugin_action_links( $links ) {
        // Link zur Einstellungsseite bauen
        $url = admin_url( 'admin.php?page=mw-poll-settings' );
        $settings_link = '<a href="' . esc_url( $url ) . '">Einstellungen</a>';
        
        // Link am Anfang des Arrays einfügen (vor "Deaktivieren")
        array_unshift( $links, $settings_link );
        
        return $links;
    }
}


// Plugin starten
new MW_Online_Polls();
<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RolesPermissionsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $root = Role::updateOrcreate(['name' => 'root']);
        $admin = Role::updateOrcreate(['name' => 'admin']);
        $moderator = Role::updateOrcreate(['name' => 'moderator']);
        $support = Role::updateOrcreate(['name' => 'support']);
        $petFinder = Role::updateOrcreate(['name' => 'pet-finder']);
        $petOwner = Role::updateOrcreate(['name' => 'pet-owner']);
        $volunteer = Role::updateOrcreate(['name' => 'volunteer']);

        $perm_system = Permission::updateOrcreate(['name' => 'system']);
        $perm_instagram = Permission::updateOrcreate(['name' => 'instagram']);
        $perm_view_form_submissions = Permission::updateOrcreate(['name' => 'view form submissions']);
        $perm_compare_form_submissions = Permission::updateOrcreate(['name' => 'compare form submissions']);
        $perm_delete_form_submissions = Permission::updateOrcreate(['name' => 'delete form submissions']);
        $perm_view_dashboard = Permission::updateOrcreate(['name' => 'view dashboard']);
        $perm_edit_pet = Permission::updateOrcreate(['name' => 'edit pet']);
        $perm_view_pet = Permission::updateOrcreate(['name' => 'view pet']);
        $perm_view_system_activity = Permission::updateOrcreate(['name' => 'view system activity']);
        $perm_add_links = Permission::updateOrcreate(['name' => 'add links']);
        $perm_upload_pet_media = Permission::updateOrcreate(['name' => 'upload pet media']);

        $perm_comment_pet = Permission::updateOrcreate(['name' => 'comment pet']);
        $perm_update_pet_tags = Permission::updateOrcreate(['name' => 'update pet tags']);
        $perm_view_reunited = Permission::updateOrcreate(['name' => 'view reunited']);
        $perm_accept_reunited = Permission::updateOrcreate(['name' => 'accept reunited']);
        $perm_grant_waiver = Permission::updateOrcreate(['name' => 'grant waiver']);
        $perm_associate_user = Permission::updateOrcreate(['name' => 'associate user']);

        $perm_reposition_post = Permission::updateOrcreate(['name' => 'reposition post']);
        $perm_manage_posts = Permission::updateOrcreate(['name' => 'manage posts']);
        $perm_view_storytelling = Permission::updateOrcreate(['name' => 'view storytelling']);
        $perm_generate_post_seo = Permission::updateOrcreate(['name' => 'generate post seo']);
        $perm_impersonate_users = Permission::updateOrcreate(['name' => 'impersonate users']);
        $perm_track_users = Permission::updateOrcreate(['name' => 'track users']);
        $perm_ban_users = Permission::updateOrcreate(['name' => 'ban users']);
        $perm_view_expired_pets = Permission::updateOrcreate(['name' => 'view expired pets']);
        $perm_manage_orders = Permission::updateOrcreate(['name' => 'manage orders']);
        $perm_set_primary_photo = Permission::updateOrcreate(['name' => 'set primary photo']);
        $perm_approve_testimonial = Permission::updateOrcreate(['name' => 'approve testimonial']);
        $perm_manage_local_networks = Permission::updateOrcreate(['name' => 'manage local networks']);
        $perm_manage_social_groups = Permission::updateOrcreate(['name' => 'manage social groups']);
        $perm_discover_social_groups = Permission::updateOrcreate(['name' => 'discover social groups']);
        $perm_manage_sponsors = Permission::updateOrcreate(['name' => 'manage sponsors']);
        $perm_view_sponsors = Permission::updateOrcreate(['name' => 'view sponsors']);
        $perm_manage_pet_media = Permission::updateOrcreate(['name' => 'manage pet media']);
        $perm_manage_meetups = Permission::updateOrcreate(['name' => 'manage meetups']);
        $perm_manage_lists = Permission::updateOrcreate(['name' => 'manage lists']);
        $perm_manage_messages = Permission::updateOrcreate(['name' => 'manage messages']);
        $perm_manage_calco_downloads = Permission::updateOrcreate(['name' => 'manage calco downloads']);
        $perm_view_private_pet_details = Permission::updateOrcreate(['name' => 'view private pet details']);
        $perm_manage_reputation = Permission::updateOrcreate(['name' => 'manage reputation']);
        $perm_manage_pet_features = Permission::updateOrcreate(['name' => 'manage pet features']);
        $perm_transfer_post_ownership = Permission::updateOrcreate(['name' => 'transfer post ownership']);
        $perm_moderate_app_content = Permission::updateOrcreate(['name' => 'moderate app content']);

        $root->givePermissionTo($perm_view_system_activity);
        $root->givePermissionTo($perm_instagram);
        $admin->givePermissionTo($perm_view_system_activity);

        $root->givePermissionTo($perm_view_form_submissions);
        $admin->givePermissionTo($perm_view_form_submissions);
        $moderator->givePermissionTo($perm_view_form_submissions);
        $support->givePermissionTo($perm_view_form_submissions);
        $volunteer->givePermissionTo($perm_view_form_submissions);

        $root->givePermissionTo($perm_delete_form_submissions);
        $admin->givePermissionTo($perm_delete_form_submissions);
        $moderator->givePermissionTo($perm_delete_form_submissions);
        $support->givePermissionTo($perm_delete_form_submissions);
        $volunteer->givePermissionTo($perm_delete_form_submissions);

        $root->givePermissionTo($perm_view_reunited);
        $admin->givePermissionTo($perm_view_reunited);
        $moderator->givePermissionTo($perm_view_reunited);
        $support->givePermissionTo($perm_view_reunited);
        $volunteer->givePermissionTo($perm_view_reunited);

        $root->givePermissionTo($perm_accept_reunited);
        $admin->givePermissionTo($perm_accept_reunited);
        $moderator->givePermissionTo($perm_accept_reunited);
        $support->givePermissionTo($perm_accept_reunited);

        $root->givePermissionTo($perm_compare_form_submissions);
        $admin->givePermissionTo($perm_compare_form_submissions);

        $root->givePermissionTo($perm_view_dashboard);
        $admin->givePermissionTo($perm_view_dashboard);
        $moderator->givePermissionTo($perm_view_dashboard);
        $support->givePermissionTo($perm_view_dashboard);

        $root->givePermissionTo($perm_edit_pet);
        $admin->givePermissionTo($perm_edit_pet);
        $moderator->givePermissionTo($perm_edit_pet);

        $root->givePermissionTo($perm_view_pet);
        $admin->givePermissionTo($perm_view_pet);
        $moderator->givePermissionTo($perm_view_pet);
        $support->givePermissionTo($perm_view_pet);
        $volunteer->givePermissionTo($perm_view_pet);

        $root->givePermissionTo($perm_comment_pet);
        $admin->givePermissionTo($perm_comment_pet);
        $moderator->givePermissionTo($perm_comment_pet);
        $support->givePermissionTo($perm_comment_pet);
        $volunteer->givePermissionTo($perm_comment_pet);

        $root->givePermissionTo($perm_add_links);
        $admin->givePermissionTo($perm_add_links);
        $moderator->givePermissionTo($perm_add_links);
        $support->givePermissionTo($perm_add_links);
        $volunteer->givePermissionTo($perm_add_links);

        $root->givePermissionTo($perm_update_pet_tags);
        $admin->givePermissionTo($perm_update_pet_tags);

        $root->givePermissionTo($perm_system);
        $admin->givePermissionTo($perm_system);

        $root->givePermissionTo($perm_generate_post_seo);
        $admin->givePermissionTo($perm_generate_post_seo);

        $root->givePermissionTo($perm_reposition_post);
        $admin->givePermissionTo($perm_reposition_post);
        $moderator->givePermissionTo($perm_reposition_post);

        $root->givePermissionTo($perm_manage_posts);
        $admin->givePermissionTo($perm_manage_posts);
        $moderator->givePermissionTo($perm_manage_posts);

        $root->givePermissionTo($perm_manage_pet_media);
        $admin->givePermissionTo($perm_manage_pet_media);
        $moderator->givePermissionTo($perm_manage_pet_media);

        $root->givePermissionTo($perm_grant_waiver);
        $admin->givePermissionTo($perm_grant_waiver);
        $moderator->givePermissionTo($perm_grant_waiver);
        $support->givePermissionTo($perm_grant_waiver);

        $root->givePermissionTo($perm_upload_pet_media);
        $admin->givePermissionTo($perm_upload_pet_media);
        $moderator->givePermissionTo($perm_upload_pet_media);

        $root->givePermissionTo($perm_associate_user);
        $admin->givePermissionTo($perm_associate_user);
        $moderator->givePermissionTo($perm_associate_user);

        $root->givePermissionTo($perm_view_storytelling);
        $admin->givePermissionTo($perm_view_storytelling);
        $moderator->givePermissionTo($perm_view_storytelling);
        $volunteer->givePermissionTo($perm_view_storytelling);

        $root->givePermissionTo($perm_impersonate_users);
        $admin->givePermissionTo($perm_impersonate_users);
        $moderator->givePermissionTo($perm_impersonate_users);

        $root->givePermissionTo($perm_track_users);
        $admin->givePermissionTo($perm_track_users);
        $moderator->givePermissionTo($perm_track_users);

        $root->givePermissionTo($perm_ban_users);
        $admin->givePermissionTo($perm_ban_users);
        $moderator->givePermissionTo($perm_ban_users);

        $root->givePermissionTo($perm_view_expired_pets);
        $admin->givePermissionTo($perm_view_expired_pets);
        $moderator->givePermissionTo($perm_view_expired_pets);

        $root->givePermissionTo($perm_manage_orders);
        $admin->givePermissionTo($perm_manage_orders);
        $support->givePermissionTo($perm_manage_orders);

        $root->givePermissionTo($perm_set_primary_photo);
        $admin->givePermissionTo($perm_set_primary_photo);
        $moderator->givePermissionTo($perm_set_primary_photo);
        $volunteer->givePermissionTo($perm_set_primary_photo);

        $root->givePermissionTo($perm_approve_testimonial);
        $admin->givePermissionTo($perm_approve_testimonial);

        $root->givePermissionTo($perm_manage_local_networks);
        $admin->givePermissionTo($perm_manage_local_networks);

        $root->givePermissionTo($perm_manage_social_groups);
        $admin->givePermissionTo($perm_manage_social_groups);
        $moderator->givePermissionTo($perm_manage_social_groups);

        $root->givePermissionTo($perm_discover_social_groups);
        $admin->givePermissionTo($perm_discover_social_groups);

        $root->givePermissionTo($perm_manage_sponsors);
        $admin->givePermissionTo($perm_manage_sponsors);

        $root->givePermissionTo($perm_manage_meetups);
        $admin->givePermissionTo($perm_manage_meetups);

        $root->givePermissionTo($perm_manage_lists);
        $admin->givePermissionTo($perm_manage_lists);
        $moderator->givePermissionTo($perm_manage_lists);

        $root->givePermissionTo($perm_moderate_app_content);
        $admin->givePermissionTo($perm_moderate_app_content);
        $moderator->givePermissionTo($perm_moderate_app_content);

        $root->givePermissionTo($perm_manage_messages);
        $admin->givePermissionTo($perm_manage_messages);
        $moderator->givePermissionTo($perm_manage_messages);

        $root->givePermissionTo($perm_view_sponsors);
        $admin->givePermissionTo($perm_view_sponsors);
        $moderator->givePermissionTo($perm_view_sponsors);

        $root->givePermissionTo($perm_view_private_pet_details);
        $admin->givePermissionTo($perm_view_private_pet_details);
        $moderator->givePermissionTo($perm_view_private_pet_details);

        $root->givePermissionTo($perm_manage_pet_features);
        $admin->givePermissionTo($perm_manage_pet_features);
        $moderator->givePermissionTo($perm_manage_pet_features);

        $root->givePermissionTo($perm_manage_calco_downloads);
        $admin->givePermissionTo($perm_manage_calco_downloads);

        $root->givePermissionTo($perm_manage_reputation);
        $admin->givePermissionTo($perm_manage_reputation);
        $moderator->givePermissionTo($perm_manage_reputation);

        $root->givePermissionTo($perm_transfer_post_ownership);
        $admin->givePermissionTo($perm_transfer_post_ownership);
        $moderator->givePermissionTo($perm_transfer_post_ownership);
    }
}

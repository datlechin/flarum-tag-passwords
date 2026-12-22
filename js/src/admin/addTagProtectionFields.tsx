import app from 'flarum/admin/app';
import { extend } from 'flarum/common/extend';
import GroupSelector from 'flarum/common/components/GroupSelector';
import Switch from 'flarum/common/components/Switch';
import Group from 'flarum/common/models/Group';
import Stream from 'flarum/common/utils/Stream';
import EditTagModal from 'ext:flarum/tags/admin/components/EditTagModal';

export default function addTagProtectionFields() {
  extend(EditTagModal.prototype, 'oninit', function () {
    this.requirePassword = Stream(!!this.tag.isPasswordProtected());
    this.newPassword = Stream('');
    this.restrictToGroups = Stream(!!this.tag.isGroupProtected());
    this.protectedGroupIds = Stream((this.tag.protectedGroupIds() || []).map(String));
  });

  extend(EditTagModal.prototype, 'fields', function (items) {
    const trans = (key: string) => app.translator.trans(`datlechin-tag-passwords.admin.edit_tag.${key}`);
    const hasPassword = !!this.tag.isPasswordProtected();

    items.add(
      'tagPasswords',
      <div className="Form-group">
        <label>{trans('protection_label')}</label>
        <Switch state={this.requirePassword()} onchange={this.requirePassword}>
          {trans('password_label')}
        </Switch>
        {this.requirePassword() && (
          <div className="Form-group">
            <div className="helpText">{trans('password_help')}</div>
            <input
              className="FormControl"
              type="password"
              autocomplete="new-password"
              required={!hasPassword}
              placeholder={hasPassword ? trans('password_unchanged_placeholder') : ''}
              bidi={this.newPassword}
            />
          </div>
        )}
        <Switch state={this.restrictToGroups()} onchange={this.restrictToGroups}>
          {trans('groups_label')}
        </Switch>
        {this.restrictToGroups() && (
          <div className="Form-group">
            <div className="helpText">{trans('groups_help')}</div>
            <GroupSelector multiple value={this.protectedGroupIds()} onchange={this.protectedGroupIds} exclude={[Group.GUEST_ID, Group.MEMBER_ID]} />
          </div>
        )}
      </div>,
      7
    );
  });

  extend(EditTagModal.prototype, 'submitData', function (data) {
    const attributes = data as Record<string, unknown>;

    if (this.requirePassword() && this.newPassword()) {
      attributes.password = this.newPassword();
    } else if (!this.requirePassword() && this.tag.isPasswordProtected()) {
      attributes.password = null;
    }

    attributes.protectedGroupIds = this.restrictToGroups() ? this.protectedGroupIds().map(Number) : [];
  });
}

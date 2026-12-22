import app from 'flarum/forum/app';
import Component, { type ComponentAttrs } from 'flarum/common/Component';
import Button from 'flarum/common/components/Button';
import Icon from 'flarum/common/components/Icon';
import Stream from 'flarum/common/utils/Stream';
import type Tag from 'ext:flarum/tags/common/models/Tag';
import type Mithril from 'mithril';

import { isLocked, lockIcon } from '../utils';

export interface IUnlockFormsAttrs extends ComponentAttrs {
  tags: Tag[];
  onunlock: (tag: Tag) => void;
}

/**
 * One form for each protected tag that is still locked.
 */
export default class UnlockForms extends Component<IUnlockFormsAttrs> {
  passwords: Record<string, Stream<string>> = {};
  loading: string | null = null;

  view() {
    const tags = this.attrs.tags;

    return (
      <div className="TagPasswords">
        <Icon name={lockIcon(tags.find(isLocked))} className="TagPasswords-icon" />
        {tags.map((tag) => this.form(tag))}
      </div>
    );
  }

  form(tag: Tag): Mithril.Children {
    const name = tag.name();

    if (!isLocked(tag)) {
      return (
        <p className="TagPasswords-text TagPasswords-text--unlocked">
          <Icon name="fas fa-unlock" /> {app.translator.trans('datlechin-tag-passwords.forum.unlock.unlocked_text', { tag: name })}
        </p>
      );
    }

    if (!tag.isPasswordProtected()) {
      return <p className="TagPasswords-text">{app.translator.trans('datlechin-tag-passwords.forum.unlock.group_text', { tag: name })}</p>;
    }

    if (!app.session.user) {
      return (
        <div className="TagPasswords-form">
          <p className="TagPasswords-text">{app.translator.trans('datlechin-tag-passwords.forum.unlock.log_in_text', { tag: name })}</p>
          <Button className="Button Button--primary" onclick={() => app.modal.show(() => import('flarum/forum/components/LogInModal'))}>
            {app.translator.trans('core.forum.header.log_in_link')}
          </Button>
        </div>
      );
    }

    const password = (this.passwords[tag.id()!] ??= Stream(''));

    return (
      <form className="TagPasswords-form" onsubmit={(e: SubmitEvent) => this.unlock(e, tag)}>
        <label className="TagPasswords-text" for={`TagPasswords-${tag.id()}`}>
          {app.translator.trans('datlechin-tag-passwords.forum.unlock.password_text', { tag: name })}
        </label>
        <div className="TagPasswords-controls">
          <input
            id={`TagPasswords-${tag.id()}`}
            className="FormControl"
            type="password"
            autocomplete="off"
            placeholder={app.translator.trans('datlechin-tag-passwords.forum.unlock.password_placeholder', {}, true)}
            bidi={password}
            disabled={this.loading !== null}
          />
          <Button type="submit" className="Button Button--primary" loading={this.loading === tag.id()} disabled={!password()}>
            {app.translator.trans('datlechin-tag-passwords.forum.unlock.submit_button')}
          </Button>
        </div>
      </form>
    );
  }

  unlock(e: SubmitEvent, tag: Tag) {
    e.preventDefault();

    this.loading = tag.id()!;

    app
      .request({
        method: 'POST',
        url: `${app.forum.attribute('apiUrl')}/tags/${tag.id()}/unlock`,
        body: { data: { attributes: { password: this.passwords[tag.id()!]() } } },
      })
      .then(
        (payload: any) => {
          app.store.pushPayload(payload);
          this.attrs.onunlock(tag);
        },
        () => this.passwords[tag.id()!]('')
      )
      .finally(() => {
        this.loading = null;
        m.redraw();
      });
  }
}

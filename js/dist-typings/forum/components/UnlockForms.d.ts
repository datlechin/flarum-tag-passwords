import Component, { type ComponentAttrs } from 'flarum/common/Component';
import Stream from 'flarum/common/utils/Stream';
import type Tag from 'ext:flarum/tags/common/models/Tag';
import type Mithril from 'mithril';
export interface IUnlockFormsAttrs extends ComponentAttrs {
    tags: Tag[];
    onunlock: (tag: Tag) => void;
}
/**
 * One form for each protected tag that is still locked.
 */
export default class UnlockForms extends Component<IUnlockFormsAttrs> {
    passwords: Record<string, Stream<string>>;
    loading: string | null;
    view(): JSX.Element;
    form(tag: Tag): Mithril.Children;
    unlock(e: SubmitEvent, tag: Tag): void;
}

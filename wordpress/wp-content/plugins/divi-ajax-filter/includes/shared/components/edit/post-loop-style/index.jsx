import react from "react";

import LoopTemplates from "./loop-templates";
import CustomLoopLayout from "./custom-loop-layout";
import ShortcodeLayout from "./shortcode-layout";

export default function PostLoopStyle({loopStyle, posts, postQuery, loopTemplates, postSettings, loopLayout, loopTemplatesCustom, noResultsText, noResultsLayout, shortcodeName, buttonFullwidth}) {
    return (
        <>
        {loopStyle === 'off' && <CustomLoopLayout postSettings={postSettings} postQuery={postQuery} loopLayout={loopLayout} noResultsText={noResultsText} noResultsLayout={noResultsLayout}  />}
        {loopStyle === 'on' && <LoopTemplates posts={posts} postSettings={postSettings} loopTemplates={loopTemplates} postQuery={postQuery} loopTemplatesCustom={loopTemplatesCustom} noResultsText={noResultsText} noResultsLayout={noResultsLayout} buttonFullwidth={buttonFullwidth} />}
        {loopStyle === 'shortcode' && <ShortcodeLayout postQuery={postQuery} shortcodeName={shortcodeName} noResultsText={noResultsText} noResultsLayout={noResultsLayout}  />}
        </>
      );
}
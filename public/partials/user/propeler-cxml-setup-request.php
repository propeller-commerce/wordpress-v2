<?php
if (! defined('ABSPATH')) exit;
echo '<?xml version="1.0"?>' . "\n";
?>
<!DOCTYPE cXML SYSTEM "http://xml.cxml.org/schemas/cXML/1.2.019/cXML.dtd">
<cXML payloadID="<?php echo esc_attr($data->sessionId); ?>" timestamp="<?php echo esc_attr($data->timestamp); ?>">
    <Response>
        <Status code="200" text="OK" />
        <PunchOutSetupResponse>
            <StartPage>
                <?php // The URL must contain NO surrounding whitespace/newlines: the character content of <URL> IS the start-page URL, and stricter ERP parsers (Coupa/Ariba) include leading/trailing whitespace in the URL, producing an "invalid start page URL". Keep it on one line.
                // esc_url_raw is intentional: this URL is inside a CDATA section of a text/xml document (Content-Type: text/xml), not HTML. esc_url() would encode & as &#038; and break cXML ERP punchout sessions. Per WP docs, esc_url_raw() is correct for non-HTML output contexts (XML, HTTP headers, DB queries). ?>
                <URL><![CDATA[<?php echo esc_url_raw($data->startUrl); ?>]]></URL>
            </StartPage>
        </PunchOutSetupResponse>
    </Response>
</cXML>
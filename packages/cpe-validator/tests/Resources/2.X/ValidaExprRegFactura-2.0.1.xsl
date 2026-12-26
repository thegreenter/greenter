<?xml version="1.0" encoding="UTF-8"?>
<!-- Mismos parámetros y formato de mensajes que los XSL de thegreenter/sunat-xsl-reglas -->
<xsl:stylesheet version="1.0"
                xmlns:xsl="http://www.w3.org/1999/XSL/Transform"
                xmlns:cbc="urn:oasis:names:specification:ubl:schema:xsd:CommonBasicComponents-2"
                xmlns:php="http://php.net/xsl">
    <xsl:param name="motorRegex" select="'auto'"/>
    <xsl:param name="detenerEnError" select="'si'"/>
    <xsl:template match="/*">
        <xsl:call-template name="validate">
            <xsl:with-param name="code" select="'2074'"/>
            <xsl:with-param name="node" select="cbc:UBLVersionID"/>
            <xsl:with-param name="regexp" select="'^(2.1)$'"/>
        </xsl:call-template>
        <xsl:call-template name="validate">
            <xsl:with-param name="code" select="'2072'"/>
            <xsl:with-param name="node" select="cbc:CustomizationID"/>
            <xsl:with-param name="regexp" select="'^(2.0)$'"/>
        </xsl:call-template>
    </xsl:template>
    <xsl:template name="validate">
        <xsl:param name="code"/>
        <xsl:param name="node"/>
        <xsl:param name="regexp"/>
        <xsl:if test="$node and $motorRegex = 'php' and php:function('preg_match', concat('~', $regexp, '~u'), string($node)) != 1">
            <xsl:variable name="result" select="concat('1|', $code, '|INFO|/Invoice/', name($node), '|', $node)"/>
            <xsl:choose>
                <xsl:when test="$detenerEnError != 'no'">
                    <xsl:message terminate="yes"><xsl:value-of select="$result"/></xsl:message>
                </xsl:when>
                <xsl:otherwise>
                    <xsl:message terminate="no"><xsl:value-of select="$result"/></xsl:message>
                </xsl:otherwise>
            </xsl:choose>
        </xsl:if>
    </xsl:template>
</xsl:stylesheet>

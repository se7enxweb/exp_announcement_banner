<?php
/**
 * File containing the expAnnouncementBannerInstaller class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version), see LICENSE
 * @package exp_announcement_banner
 */

/**
 * Creates the content class "Announcement banner" and, on request, a folder for the banners.
 * Idempotent: a class that exists gets the attributes it lacks (optional, appended), nothing else changes.
 * Used by bin/php/install.php (./console ext:exp_announcement_banner:install).
 */
class expAnnouncementBannerInstaller
{
    const CLASS_GROUP = 'Content';

    /** @var bool */
    protected $dryRun;
    /** @var int */
    protected $userId;
    /** @var string */
    protected $language;
    /** @var callable|null receives each report line */
    protected $output;
    /** @var bool whether a step failed */
    public $failed = false;

    /**
     * @param bool $dryRun report only
     * @param int $userId owner of what is created
     * @param callable|null $output function ( string $line )
     */
    public function __construct( $dryRun, $userId, $output = null )
    {
        $this->dryRun = (bool)$dryRun;
        $this->userId = (int)$userId;
        $this->language = (string)eZContentObject::defaultLanguage();
        $this->output = $output;
    }

    protected function line( $text, $change = false )
    {
        $prefix = $change ? ( $this->dryRun ? 'WOULD ' : 'DONE  ' ) : 'OK    ';
        if ( $this->output )
            call_user_func( $this->output, $prefix . $text );
    }

    /**
     * The attributes of the class, in their order on the edit form.
     *
     * @return array identifier => array( type, name, required, description, params )
     */
    public static function attributeDefinitions()
    {
        return array(
            expAnnouncementBanner::ATTR_TITLE => array( 'type' => 'ezstring', 'name' => 'Title', 'required' => true,
                'params' => array( 'max_length' => 120 ) ),
            expAnnouncementBanner::ATTR_MESSAGE => array( 'type' => 'eztext', 'name' => 'Message', 'required' => true,
                'params' => array( 'rows' => 4 ) ),
            expAnnouncementBanner::ATTR_SEVERITY => array( 'type' => 'ezselection', 'name' => 'Severity', 'required' => true,
                'params' => array( 'options' => array( 'Information', 'Warning', 'Critical' ) ) ),
            expAnnouncementBanner::ATTR_DISMISSIBLE => array( 'type' => 'ezboolean', 'name' => 'Visitors may dismiss it', 'required' => false,
                'params' => array( 'default' => 1 ) ),
            expAnnouncementBanner::ATTR_START => array( 'type' => 'ezdatetime', 'name' => 'Show from (empty: at once)', 'required' => false,
                'params' => array() ),
            expAnnouncementBanner::ATTR_END => array( 'type' => 'ezdatetime', 'name' => 'Show until (empty: until removed)', 'required' => false,
                'params' => array() ),
            expAnnouncementBanner::ATTR_LINK => array( 'type' => 'ezurl', 'name' => 'Link (optional)', 'required' => false,
                'params' => array() ),
            expAnnouncementBanner::ATTR_SITEACCESSES => array( 'type' => 'ezstring', 'name' => 'Siteaccesses (comma separated, empty: all)', 'required' => false,
                'params' => array( 'max_length' => 255 ) ),
            expAnnouncementBanner::ATTR_SUBTREES => array( 'type' => 'ezobjectrelationlist', 'name' => 'Only below these pages (empty: every page)', 'required' => false,
                'params' => array() ),
        );
    }

    /** The ezselection class XML of option labels (ids 0..n-1). */
    public static function selectionXml( array $options )
    {
        $doc = new DOMDocument( '1.0', 'utf-8' );
        $root = $doc->createElement( 'ezselection' );
        $doc->appendChild( $root );
        $list = $doc->createElement( 'options' );
        $root->appendChild( $list );
        $i = 0;
        foreach ( $options as $name )
        {
            $node = $doc->createElement( 'option' );
            $node->setAttribute( 'id', (string)$i++ );
            $node->setAttribute( 'name', (string)$name );
            $list->appendChild( $node );
        }
        return $doc->saveXML();
    }

    protected function createAttribute( eZContentClass $class, $identifier, array $def, $placement, $initializeObjects )
    {
        $values = array(
            'version' => eZContentClass::VERSION_STATUS_DEFINED, 'identifier' => $identifier, 'name' => $def['name'],
            'placement' => $placement, 'is_required' => $def['required'] ? 1 : 0, 'is_searchable' => 0,
            'can_translate' => 1, 'is_information_collector' => 0,
        );
        $attribute = eZContentClassAttribute::create( (int)$class->attribute( 'id' ), $def['type'], $values, $this->language );
        $dataType = $attribute->dataType();
        if ( $dataType )
            $dataType->initializeClassAttribute( $attribute );
        switch ( $def['type'] )
        {
            case 'ezstring':
                $attribute->setAttribute( 'data_int1', (int)$def['params']['max_length'] );
                break;
            case 'eztext':
                $attribute->setAttribute( 'data_int1', (int)$def['params']['rows'] );
                break;
            case 'ezselection':
                $attribute->setAttribute( 'data_int1', 0 );
                $attribute->setAttribute( 'data_text5', self::selectionXml( $def['params']['options'] ) );
                break;
            case 'ezboolean':
                $attribute->setAttribute( 'data_int3', (int)$def['params']['default'] );
                break;
            case 'ezdatetime':
                // 0: no default, the field starts empty
                $attribute->setAttribute( 'data_int1', 0 );
                break;
        }
        $attribute->store();
        if ( $initializeObjects )
            $attribute->initializeObjectAttributes();
        return $attribute;
    }

    /**
     * Creates the class, or completes it.
     *
     * @return eZContentClass|null
     */
    public function installClass()
    {
        $identifier = expAnnouncementBanner::classIdentifier();
        $definitions = self::attributeDefinitions();
        $class = eZContentClass::fetchByIdentifier( $identifier );
        if ( $class instanceof eZContentClass )
        {
            $have = array();
            $placement = 0;
            foreach ( $class->fetchAttributes() as $a )
            {
                $have[$a->attribute( 'identifier' )] = $a->attribute( 'data_type_string' );
                $placement = max( $placement, (int)$a->attribute( 'placement' ) );
            }
            foreach ( $definitions as $ai => $def )
            {
                if ( isset( $have[$ai] ) && $have[$ai] !== $def['type'] )
                {
                    $this->line( "FAIL  class $identifier: attribute $ai is {$have[$ai]}, expected {$def['type']} (fix it by hand)" );
                    $this->failed = true;
                }
            }
            $missing = array_diff_key( $definitions, $have );
            foreach ( $missing as $ai => $def )
            {
                $this->line( "class $identifier: add attribute $ai ({$def['type']}, optional)", true );
                if ( $this->dryRun )
                    continue;
                $def['required'] = false;
                $db = eZDB::instance();
                $db->begin();
                $this->createAttribute( $class, $ai, $def, ++$placement, true );
                $db->commit();
            }
            if ( !$missing )
                $this->line( "class $identifier exists with every attribute (" . count( $have ) . ')' );
            return $class;
        }

        $this->line( "create class $identifier (" . count( $definitions ) . ' attributes) in the group "' . self::CLASS_GROUP . '"', true );
        if ( $this->dryRun )
            return null;
        $db = eZDB::instance();
        $db->begin();
        $class = eZContentClass::create( $this->userId, array(
            'version' => eZContentClass::VERSION_STATUS_DEFINED,
            'identifier' => $identifier,
            'remote_id' => 'exp_announcement_banner_class_' . $identifier,
            'contentobject_name' => '<title>',
            'is_container' => 0,
            'always_available' => 1,
            'name' => 'Announcement banner',
            'description' => 'A site-wide message shown above the pages: scheduled, by severity, per siteaccess or subtree.',
        ), $this->language );
        $class->store();
        $placement = 0;
        foreach ( $definitions as $ai => $def )
            $this->createAttribute( $class, $ai, $def, ++$placement, false );
        $group = eZContentClassGroup::fetchByName( self::CLASS_GROUP );
        if ( !$group )
        {
            $group = eZContentClassGroup::create( $this->userId );
            $group->setAttribute( 'name', self::CLASS_GROUP );
            $group->store();
        }
        eZContentClassClassGroup::create( $class->attribute( 'id' ), eZContentClass::VERSION_STATUS_DEFINED,
                                          $group->attribute( 'id' ), $group->attribute( 'name' ) )->store();
        $db->commit();
        eZContentClass::expireCache();
        return $class;
    }

    /**
     * Creates a folder for the banners below $parentNodeId unless a child of that name exists.
     *
     * @param int $parentNodeId
     * @param string $name
     * @return int the folder's node id, 0 when nothing was made (dry run, failure)
     */
    public function installFolder( $parentNodeId, $name )
    {
        $parent = eZContentObjectTreeNode::fetch( (int)$parentNodeId );
        if ( !$parent instanceof eZContentObjectTreeNode )
        {
            $this->line( "FAIL  no node $parentNodeId for the banner folder" );
            $this->failed = true;
            return 0;
        }
        foreach ( (array)$parent->children() as $child )
        {
            if ( $child->attribute( 'name' ) === $name )
            {
                $this->line( "folder \"$name\" exists below node $parentNodeId (node " . $child->attribute( 'node_id' ) . ')' );
                return (int)$child->attribute( 'node_id' );
            }
        }
        $this->line( "create folder \"$name\" below node $parentNodeId", true );
        if ( $this->dryRun )
            return 0;
        $object = eZContentFunctions::createAndPublishObject( array(
            'class_identifier' => 'folder',
            'parent_node_id' => (int)$parentNodeId,
            'creator_id' => $this->userId,
            'attributes' => array( 'name' => $name ),
        ) );
        if ( !$object instanceof eZContentObject )
        {
            $this->line( "FAIL  the folder \"$name\" could not be published" );
            $this->failed = true;
            return 0;
        }
        return (int)$object->attribute( 'main_node_id' );
    }
}
